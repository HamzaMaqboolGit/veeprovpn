import {
  CallHandler,
  ExecutionContext,
  Injectable,
  Inject,
  NestInterceptor,
} from "@nestjs/common";
import { Observable, tap } from "rxjs";
import { DatabaseService } from "../database/database.service";

@Injectable()
export class AdminAuditInterceptor implements NestInterceptor {
  constructor(@Inject(DatabaseService) private readonly db: DatabaseService) {}

  intercept(context: ExecutionContext, next: CallHandler): Observable<unknown> {
    const request = context.switchToHttp().getRequest<any>();
    const method = String(request.method ?? "GET").toUpperCase();
    const path = String(request.originalUrl ?? request.url ?? "").split("?")[0];
    const segments = path.split("/").filter(Boolean);
    const adminIndex = segments.indexOf("admin");
    const entity = segments[adminIndex + 1] ?? "admin";
    const entityId = segments[adminIndex + 2] ?? undefined;
    const action = method === "GET" ? "VIEW" : method === "POST" ? "CREATE" : method === "PUT" || method === "PATCH" ? "UPDATE" : method === "DELETE" ? "DELETE" : method;

    return next.handle().pipe(
      tap(() => {
        const userId = request.user?.sub;
        if (!userId) return;
        void this.db.auditLog.create({
          data: {
            userId,
            action,
            entity,
            entityId,
            metadata: { method, path },
          },
        }).catch(() => undefined);
      }),
    );
  }
}
