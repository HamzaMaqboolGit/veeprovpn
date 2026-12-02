import { IsEmail, IsString, MinLength } from 'class-validator';
export class RegisterDto { @IsEmail() email!: string; @IsString() @MinLength(8) password!: string; @IsString() @MinLength(1) name!: string; }
export class LoginDto { @IsEmail() email!: string; @IsString() @MinLength(1) password!: string; }
export class SessionTokenDto { @IsString() @MinLength(32) sessionToken!: string; }
export class GuestSessionDto { @IsString() @MinLength(8) installationId!: string; }
