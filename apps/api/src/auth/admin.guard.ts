import { CanActivate, ExecutionContext, Injectable, Inject, UnauthorizedException, ForbiddenException } from '@nestjs/common';
import { JwtService } from '@nestjs/jwt';
import { DatabaseService } from '../database/database.service';

@Injectable()
export class AdminGuard implements CanActivate {
  constructor(@Inject(JwtService) private readonly jwt: JwtService, @Inject(DatabaseService) private readonly db: DatabaseService) {}
  async canActivate(context: ExecutionContext) {
    const request = context.switchToHttp().getRequest<{ headers: Record<string, string | undefined>; user?: unknown; url: string; method: string }>();
    const header = request.headers.authorization;
    if (!header?.startsWith('Bearer ')) throw new UnauthorizedException('Authentication required');
    let payload: { sub?: string };
    try { payload = await this.jwt.verifyAsync(header.slice(7)); } catch { throw new UnauthorizedException('Invalid access token'); }
    if (!payload.sub) throw new UnauthorizedException('Invalid access token');
    const sessionId = (payload as { sid?: string }).sid;
    if (!sessionId) throw new UnauthorizedException('Invalid access token');
    const session = await this.db.session.findUnique({ where: { id: sessionId } });
    if (!session || session.userId !== payload.sub || session.revokedAt || session.expiresAt <= new Date()) throw new UnauthorizedException('Session expired or revoked');
    const roles = await this.db.userRole.findMany({ where: { userId: payload.sub }, include: { role: { include: { permissions: { include: { permission: true } } } } } });
    const roleNames = roles.map(({ role }) => role.name.toUpperCase());
    if (!roleNames.some(name => ['ADMIN', 'SUPER_ADMIN'].includes(name))) throw new ForbiddenException('Admin permission required');
    if (!roleNames.includes('SUPER_ADMIN')) {
      const path = request.url.split('?')[0].replace(/^\/api\/v\d+\//, '');
      const parts = path.split('/');
      const resource = (parts[0] === 'admin' ? parts[1] : parts[0]) || 'dashboard';
      const permission = resource === 'proxy-servers' ? 'servers' : resource === 'support-tickets' ? 'support' : resource === 'email-templates' ? 'email_templates' : resource === 'admin-users' ? 'admin_users' : resource === 'email' ? 'settings' : resource;
      const required = `${permission}.${request.method === 'GET' ? 'read' : 'write'}`;
      const granted = roles.some(({ role }) => role.permissions.some(({ permission: item }) => item.name === required || item.name === 'admin.manage'));
      if (!granted) throw new ForbiddenException(`Missing permission: ${required}`);
    }
    request.user = payload;
    return true;
  }
}
