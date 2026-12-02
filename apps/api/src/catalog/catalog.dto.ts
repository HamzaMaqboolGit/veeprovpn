import { IsArray, IsBoolean, IsInt, IsNumber, IsOptional, IsString, Min } from "class-validator";
export class CreatePackageDto {
  @IsString() name!: string;
  @IsString() slug!: string;
  @IsOptional() @IsString() description?: string;
  @IsNumber() @Min(0) monthlyPrice!: number;
  @IsNumber() @Min(0) yearlyPrice!: number;
  @IsOptional() @IsString() currency?: string;
  @IsOptional() @IsInt() @Min(0) deviceLimit?: number;
  @IsOptional() @IsNumber() @Min(0) bandwidthBytes?: number;
  @IsOptional() @IsBoolean() unlimitedBandwidth?: boolean;
  @IsOptional() @IsBoolean() popular?: boolean;
  @IsOptional() @IsInt() @Min(0) displayOrder?: number;
  @IsOptional() @IsString() stripeProductId?: string;
  @IsOptional() @IsString() stripeMonthlyPriceId?: string;
  @IsOptional() @IsString() stripeYearlyPriceId?: string;
}
export class CreateLocationDto {
  @IsOptional() @IsArray() @IsString({ each: true }) serverIds?: string[];
  @IsOptional() @IsBoolean() enabled?: boolean;
  @IsOptional() @IsArray() @IsString({ each: true }) packageIds?: string[];
  @IsString() name!: string;
  @IsString() city!: string;
  @IsString() code!: string;
  @IsString() countryId!: string;
  @IsString() regionId!: string;
  @IsOptional() @IsInt() @Min(0) displayOrder?: number;
}
export class UpdatePackageDto {
  @IsOptional() @IsString() name?: string;
  @IsOptional() @IsString() slug?: string;
  @IsOptional() @IsString() description?: string;
  @IsOptional() @IsNumber() @Min(0) monthlyPrice?: number;
  @IsOptional() @IsNumber() @Min(0) yearlyPrice?: number;
  @IsOptional() @IsString() currency?: string;
  @IsOptional() @IsInt() @Min(0) deviceLimit?: number;
  @IsOptional() @IsNumber() @Min(0) bandwidthBytes?: number;
  @IsOptional() @IsBoolean() unlimitedBandwidth?: boolean;
  @IsOptional() @IsBoolean() popular?: boolean;
  @IsOptional() active?: boolean;
  @IsOptional() @IsInt() @Min(0) displayOrder?: number;
  @IsOptional() @IsString() stripeProductId?: string;
  @IsOptional() @IsString() stripeMonthlyPriceId?: string;
  @IsOptional() @IsString() stripeYearlyPriceId?: string;
}
export class UpdateLocationDto {
  @IsOptional() @IsArray() @IsString({ each: true }) serverIds?: string[];
  @IsOptional() @IsArray() @IsString({ each: true }) packageIds?: string[];
  @IsOptional() @IsString() name?: string;
  @IsOptional() @IsString() city?: string;
  @IsOptional() @IsString() code?: string;
  @IsOptional() @IsString() countryId?: string;
  @IsOptional() @IsString() regionId?: string;
  @IsOptional() @IsBoolean() enabled?: boolean;
  @IsOptional() @IsInt() @Min(0) displayOrder?: number;
}
