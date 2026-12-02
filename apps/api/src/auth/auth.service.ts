import {
  BadRequestException,
  ConflictException,
  Inject,
  Injectable,
  UnauthorizedException,
} from "@nestjs/common";
import { JwtService } from "@nestjs/jwt";
import { createHash, randomBytes } from "node:crypto";
import { compare, hash } from "bcryptjs";
import { DatabaseService } from "../database/database.service";
import { EmailService } from "../email.service";
import {
  GuestSessionDto,
  LoginDto,
  RegisterDto,
  SessionTokenDto,
} from "./auth.dto";

@Injectable()
export class AuthService {
  constructor(
    @Inject(DatabaseService) private readonly db: DatabaseService,
    @Inject(JwtService) private readonly jwt: JwtService,
    @Inject(EmailService) private readonly email: EmailService,
  ) {}
  private digest(value: string) {
    return createHash("sha256").update(value).digest("hex");
  }
  private async setting(key: string) {
    return this.db.globalSetting.findUnique({ where: { key } });
  }
  private async settingBoolean(key: string, fallback: boolean) {
    const value = (await this.setting(key))?.value;
    return typeof value === "boolean" ? value : fallback;
  }
  private async settingString(key: string, fallback: string) {
    const value = (await this.setting(key))?.value;
    return typeof value === "string" ? value : fallback;
  }
  private async settingNumber(key: string, fallback: number) {
    const value = (await this.setting(key))?.value;
    return typeof value === "number" ? value : fallback;
  }
  async register(input: RegisterDto) {
    const email = input.email.trim().toLowerCase();
    if (await this.db.user.findUnique({ where: { email } }))
      throw new ConflictException("Email is already registered");
    const user = await this.db.user.create({
      data: {
        email,
        name: input.name.trim(),
        passwordHash: await hash(input.password, 12),
      },
    });
    await this.db.auditLog.create({
      data: {
        userId: user.id,
        action: "REGISTER",
        entity: "AUTH",
        entityId: user.id,
        metadata: { email },
      },
    });
    const displayName = user.name ?? "there";
    void this.email.sendTemplate("Welcome email", email, { user_name: displayName, first_name: displayName.split(/\s+/)[0], user_email: email }).catch(() => undefined);
    return this.issue(user.id, user.email);
  }
  async login(input: LoginDto) {
    const email = input.email.trim().toLowerCase();
    const user = await this.db.user.findUnique({ where: { email } });
    if (
      !user?.passwordHash ||
      !(await compare(input.password, user.passwordHash))
    ) {
      await this.db.loginAttempt.create({ data: { email, successful: false } });
      await this.db.auditLog.create({
        data: { action: "LOGIN_FAILED", entity: "AUTH", metadata: { email } },
      });
      throw new UnauthorizedException("Invalid credentials");
    }
    await this.db.loginAttempt.create({ data: { email, successful: true } });
    await this.db.auditLog.create({
      data: {
        userId: user.id,
        action: "LOGIN",
        entity: "AUTH",
        entityId: user.id,
      },
    });
    return this.issue(user.id, user.email);
  }
  async guest(input: GuestSessionDto) {
    if (!(await this.settingBoolean("guestAccessEnabled", true)))
      throw new UnauthorizedException("Guest access is disabled");
    const existing = await this.db.guestAccount.findUnique({
      where: { installationId: input.installationId },
      include: { user: true },
    });
    if (
      existing &&
      existing.status === "ACTIVE" &&
      existing.expiresAt > new Date()
    ) {
      await this.db.guestAccount.update({
        where: { id: existing.id },
        data: { lastActiveAt: new Date() },
      });
      return this.issue(
        existing.user.id,
        existing.user.email,
        true,
        existing.id,
      );
    }
    const slug = await this.settingString("guestPackageSlug", "free");
    const pkg =
      (await this.db.package.findFirst({ where: { active: true, slug } })) ??
      (await this.db.package.findFirst({
        where: { active: true },
        orderBy: { displayOrder: "asc" },
      }));
    if (!pkg)
      throw new UnauthorizedException("No active guest package is configured");
    const rawToken = randomBytes(32).toString("hex");
    const email = `guest_${randomBytes(12).toString("hex")}@guest.invalid`;
    const days = await this.settingNumber("guestSessionDurationDays", 30);
    const allowance = await this.settingNumber("guestBandwidthGb", 1);
    const user = await this.db.user.create({
      data: {
        email,
        name: "Guest account",
        guestAccount: {
          create: {
            installationId: input.installationId,
            sessionTokenHash: this.digest(rawToken),
            packageId: pkg.id,
            bandwidthAllowanceBytes: BigInt(
              Math.round(allowance * 1024 * 1024 * 1024),
            ),
            expiresAt: new Date(Date.now() + days * 86400000),
          },
        },
      },
    });
    return this.issue(user.id, user.email, true, undefined, rawToken);
  }
  async logout(input: SessionTokenDto) {
    const session = await this.db.session.findFirst({
      where: { tokenHash: this.digest(input.sessionToken), revokedAt: null },
    });
    await this.db.session.updateMany({
      where: { tokenHash: this.digest(input.sessionToken), revokedAt: null },
      data: { revokedAt: new Date() },
    });
    if (session)
      await this.db.auditLog.create({
        data: {
          userId: session.userId,
          action: "LOGOUT",
          entity: "AUTH",
          entityId: session.userId,
        },
      });
    return { ok: true };
  }
  async logoutAll(userId: string) {
    await this.db.session.updateMany({
      where: { userId, revokedAt: null },
      data: { revokedAt: new Date() },
    });
    void this.email.sendTemplate("Password changed", (await this.db.user.findUnique({ where: { id: userId }, select: { email: true, name: true } }))?.email ?? "", { first_name: "", user_name: "" }).catch(() => undefined);
    return { ok: true };
  }
  async changePassword(
    userId: string,
    currentPassword: string,
    newPassword: string,
  ) {
    if (newPassword.length < 12)
      throw new BadRequestException(
        "New password must be at least 12 characters",
      );
    const user = await this.db.user.findUnique({
      where: { id: userId },
      select: { passwordHash: true, guestAccount: { select: { id: true } } },
    });
    // Guest accounts are created without a password. Allow the first password
    // to be set from the authenticated extension session, then keep the normal
    // current-password check for every subsequent change.
    if (!user?.passwordHash && user?.guestAccount) {
      await this.db.user.update({
        where: { id: userId },
        data: { passwordHash: await hash(newPassword, 12) },
      });
      await this.db.auditLog.create({
        data: {
          userId,
          action: "PASSWORD_CHANGED",
          entity: "AUTH",
          entityId: userId,
        },
      });
      return { ok: true };
    }
    if (
      !currentPassword ||
      !user?.passwordHash ||
      !(await compare(currentPassword, user.passwordHash))
    )
      throw new UnauthorizedException("Current password is incorrect");
    await this.db.user.update({
      where: { id: userId },
      data: { passwordHash: await hash(newPassword, 12) },
    });
    await this.db.session.updateMany({
      where: { userId, revokedAt: null },
      data: { revokedAt: new Date() },
    });
    await this.db.auditLog.create({
      data: {
        userId,
        action: "PASSWORD_CHANGED",
        entity: "AUTH",
        entityId: userId,
      },
    });
    return { ok: true };
  }
  async sessions(userId: string) {
    return this.db.session.findMany({
      where: { userId, revokedAt: null, expiresAt: { gt: new Date() } },
      select: { id: true, createdAt: true, expiresAt: true },
      orderBy: { createdAt: "desc" },
    });
  }
  async revokeSession(userId: string, id: string) {
    const session = await this.db.session.findFirst({
      where: { id, userId, revokedAt: null },
    });
    if (!session) throw new BadRequestException("Session not found");
    await this.db.session.update({
      where: { id },
      data: { revokedAt: new Date() },
    });
    await this.db.auditLog.create({
      data: { userId, action: "SESSION_REVOKED", entity: "AUTH", entityId: id },
    });
    return { ok: true };
  }
  async deleteAccount(userId: string) {
    const activeSubscription = await this.db.subscription.findFirst({
      where: { userId, status: { in: ["ACTIVE", "TRIALING", "PAST_DUE"] } },
      select: { id: true, status: true },
    });
    if (activeSubscription) {
      throw new ConflictException(
        "Cancel the active subscription before deleting this account",
      );
    }
    await this.db.$transaction(async (tx) => {
      await tx.session.deleteMany({ where: { userId } });
      await tx.refreshToken.deleteMany({ where: { userId } });
      await tx.emailVerificationToken.deleteMany({ where: { userId } });
      await tx.subscription.deleteMany({ where: { userId } });
      await tx.device.deleteMany({ where: { userId } });
      await tx.favoriteLocation.deleteMany({ where: { userId } });
      await tx.userPreference.deleteMany({ where: { userId } });
      await tx.proxySession.deleteMany({ where: { userId } });
      await tx.userRole.deleteMany({ where: { userId } });
      await tx.guestAccount.deleteMany({ where: { userId } });
      await tx.user.delete({ where: { id: userId } });
    });
    await this.db.auditLog.create({
      data: {
        userId,
        action: "ACCOUNT_DELETED",
        entity: "AUTH",
        entityId: userId,
      },
    });
    return { ok: true };
  }
  async refresh(input: SessionTokenDto) {
    const session = await this.db.session.findUnique({
      where: { tokenHash: this.digest(input.sessionToken) },
      include: { user: true },
    });
    if (!session || session.revokedAt || session.expiresAt <= new Date())
      throw new UnauthorizedException("Session expired");
    await this.db.session.update({
      where: { id: session.id },
      data: { revokedAt: new Date() },
    });
    return this.issue(session.user.id, session.user.email);
  }
  private async issue(
    userId: string,
    email: string,
    isGuest = false,
    guestId?: string,
    suppliedToken?: string,
  ) {
    const sessionToken = suppliedToken ?? randomBytes(32).toString("hex");
    const session = await this.db.session.create({
      data: {
        userId,
        tokenHash: this.digest(sessionToken),
        expiresAt: new Date(Date.now() + 1000 * 60 * 60 * 24 * 30),
      },
    });
    const accessToken = await this.jwt.signAsync(
      { sub: userId, email, sid: session.id, isGuest, guestId },
      { expiresIn: "15m" },
    );
    return {
      accessToken,
      sessionToken,
      user: { id: userId, email, isGuest, guestId },
    };
  }
}
