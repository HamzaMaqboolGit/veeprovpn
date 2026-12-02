import { BadRequestException, Body, ConflictException, Controller, Delete, Get, Inject, NotFoundException, Param, Post, Put, Query, UseGuards, UseInterceptors } from '@nestjs/common';
import { DatabaseService } from '../database/database.service';
import { CreateLocationDto, CreatePackageDto, UpdateLocationDto, UpdatePackageDto } from './catalog.dto';
import { AdminGuard } from '../auth/admin.guard';
import { AdminAuditInterceptor } from '../admin/admin-audit.interceptor';

const serverAvailabilityFields = {
  id: true, enabled: true, maintenance: true,
  health: { orderBy: { checkedAt: 'desc' }, take: 1, select: { status: true } },
} as const;

function healthyServer(server: { enabled: boolean; maintenance: boolean; health: { status: string }[] }) {
  return server.enabled && !server.maintenance && server.health[0]?.status.toLowerCase() === 'healthy';
}
@Controller() @UseInterceptors(AdminAuditInterceptor) export class CatalogController { constructor(@Inject(DatabaseService) private readonly db:DatabaseService){}
  private async saveCatalogRecord<T>(operation: PromiseLike<T>): Promise<T> {
    try {
      return await operation;
    } catch (error) {
      const code = (error as { code?: string })?.code;
      if (code === 'P2002') throw new ConflictException('This slug or location code is already in use');
      if (code === 'P2003') throw new BadRequestException('Choose existing country and region records');
      if (code === 'P2025') throw new NotFoundException('The record no longer exists');
      throw error;
    }
  }
  private packageData(dto: CreatePackageDto | UpdatePackageDto) {
    const data: any = { ...dto };
    if (dto.bandwidthBytes != null) {
      if (!Number.isSafeInteger(dto.bandwidthBytes) || dto.bandwidthBytes < 0)
        throw new BadRequestException('Bandwidth allowance must be a non-negative safe integer');
      data.bandwidthBytes = BigInt(dto.bandwidthBytes);
    }
    return data;
  }
  @Get('packages') async packages(@Query('page') pageParam?:string,@Query('limit') limitParam?:string,@Query('search') search?:string,@Query('includeArchived') includeArchived?:string){const page=Math.max(1,Number(pageParam??1));const limit=Math.min(250,Math.max(1,Number(limitParam??250)));const where={...(includeArchived==='true'?{}:{active:true}),...(search?.trim()?{OR:[{name:{contains:search.trim()}},{slug:{contains:search.trim()}},{description:{contains:search.trim()}}]}:{})};const [items,total]=await Promise.all([this.db.package.findMany({where,include:{features:{where:{feature:{enabled:true}},select:{feature:{select:{key:true,name:true}}}},locations:{include:{location:{select:{id:true,name:true,city:true,code:true}}}},servers:{include:{server:{select:{id:true,name:true,hostname:true,port:true,protocol:true}}}}},orderBy:{displayOrder:'asc'},skip:(page-1)*limit,take:limit}),this.db.package.count({where})]);return pageParam||limitParam||search||includeArchived?{items,page,limit,total,pages:Math.ceil(total/limit)}:items;}
  @Post('packages') @UseGuards(AdminGuard) createPackage(@Body() dto:CreatePackageDto){return this.saveCatalogRecord(this.db.package.create({data:this.packageData(dto)}));}
  @Put('packages/:id') @UseGuards(AdminGuard) updatePackage(@Param('id') id:string,@Body() dto:UpdatePackageDto){return this.saveCatalogRecord(this.db.package.update({where:{id},data:this.packageData(dto)}));}
  @Post('packages/:id/duplicate') @UseGuards(AdminGuard) async duplicatePackage(@Param('id') id:string){const source=await this.db.package.findUniqueOrThrow({where:{id}});const slug=`${source.slug}-copy-${Date.now()}`;return this.db.package.create({data:{name:`${source.name} copy`,slug,description:source.description,monthlyPrice:source.monthlyPrice,yearlyPrice:source.yearlyPrice,currency:source.currency,bandwidthBytes:source.bandwidthBytes,unlimitedBandwidth:source.unlimitedBandwidth,deviceLimit:source.deviceLimit,active:false,popular:false,displayOrder:source.displayOrder}});}
  @Post('packages/:id/activate') @UseGuards(AdminGuard) activatePackage(@Param('id') id:string){return this.db.package.update({where:{id},data:{active:true}});}
  @Post('packages/:id/deactivate') @UseGuards(AdminGuard) deactivatePackage(@Param('id') id:string){return this.db.package.update({where:{id},data:{active:false}});}
  @Delete('packages/:id') @UseGuards(AdminGuard) async archivePackage(@Param('id') id:string){
    const [activeSubscriptions, defaultFree] = await Promise.all([
      this.db.subscription.count({where:{packageId:id,status:{in:['ACTIVE','TRIALING']}}}),
      this.db.globalSetting.findUnique({where:{key:'defaultFreePackageId'}}),
    ]);
    if (activeSubscriptions > 0) throw new BadRequestException('Package is assigned to active subscriptions and cannot be deleted');
    if (defaultFree?.value === id) throw new BadRequestException('Default free package must be changed before deletion');
    return this.saveCatalogRecord(this.db.package.update({where:{id},data:{active:false}}));
  }
  @Get('countries') countries(){return this.db.country.findMany({where:{enabled:true},select:{id:true,code:true,name:true,flag:true},orderBy:{name:'asc'}});}
  @Get('regions') regions(@Query('countryId') countryId?:string){return this.db.region.findMany({where:countryId?{countryId}:undefined,select:{id:true,name:true,countryId:true},orderBy:{name:'asc'}});}
  @Get('locations') async locations() {
    const locations = await this.db.location.findMany({
      where: { enabled: true, country: { enabled: true } },
      include: { country: true, region: true, servers: { select: serverAvailabilityFields } },
      orderBy: { displayOrder: 'asc' },
    });
    return locations.map(({ servers, ...location }) => ({
      ...location,
      healthyServerCount: servers.filter(healthyServer).length,
    }));
  }
  @Get('admin/locations') @UseGuards(AdminGuard) async adminLocations(){
    const locations = await this.db.location.findMany({
      include: { country: true, region: true, packages: true, servers: { select: serverAvailabilityFields } },
      orderBy: { displayOrder: 'asc' },
    });
    return locations.map(({ servers, ...location }) => {
      const available = servers.some(healthyServer);
      const availability = !location.enabled || !location.country.enabled ? 'Disabled' : !servers.length ? 'No server assigned' : available ? 'Available' : 'Offline';
      return { ...location, availability, serverIds: servers.map(({ id }) => id) };
    });
  }
  private async validateLocation(countryId: string, regionId: string) {
    if (!countryId?.trim()) throw new BadRequestException('Country: select a country');
    if (!regionId?.trim()) throw new BadRequestException('Region: select a region');
    const country = await this.db.country.findUnique({ where: { id: countryId } });
    if (!country) throw new BadRequestException('Country: select an existing country');
    const region = await this.db.region.findUnique({ where: { id: regionId } });
    if (!region || region.countryId !== countryId)
      throw new BadRequestException('Region: select a region for the selected country');
  }
  private normalizeLocationFields(data: { name?: string; city?: string; code?: string }) {
    for (const [field, label] of [['name', 'Location name'], ['city', 'City'], ['code', 'Location code']] as const) {
      const value = data[field];
      if (value === undefined) continue;
      if (typeof value !== 'string' || !value.trim())
        throw new BadRequestException(`${label}: enter a value`);
      data[field] = field === 'code' ? value.trim().toUpperCase() : value.trim();
    }
  }
  @Post(['locations', 'admin/locations']) @UseGuards(AdminGuard)
  async createLocation(@Body() dto:CreateLocationDto){
    const { packageIds, serverIds, ...data } = dto;
    this.normalizeLocationFields(data);
    await this.validateLocation(data.countryId, data.regionId);
    return this.saveCatalogRecord(this.db.location.create({data:{
      ...data,
      packages: packageIds ? {create: [...new Set(packageIds)].map(packageId => ({packageId}))} : undefined,
      servers: serverIds?.length ? {connect: [...new Set(serverIds)].map(id => ({id}))} : undefined,
    }}));
  }
  @Put(['locations/:id', 'admin/locations/:id']) @UseGuards(AdminGuard)
  async updateLocation(@Param('id') id:string,@Body() dto:UpdateLocationDto){
    const current = await this.db.location.findUnique({where:{id}});
    if (!current) throw new NotFoundException('Location no longer exists');
    const { packageIds, serverIds, ...data } = dto;
    this.normalizeLocationFields(data);
    await this.validateLocation(data.countryId ?? current.countryId, data.regionId ?? current.regionId);
    return this.saveCatalogRecord(this.db.location.update({where:{id},data:{
      ...data,
      packages: packageIds ? {deleteMany:{},create:[...new Set(packageIds)].map(packageId => ({packageId}))} : undefined,
      servers: serverIds?.length ? {connect: [...new Set(serverIds)].map(id => ({id}))} : undefined,
    },include:{country:true,region:true,packages:true}}));
  }
  @Delete('locations/:id') @UseGuards(AdminGuard) disableLocation(@Param('id') id:string){return this.saveCatalogRecord(this.db.location.update({where:{id},data:{enabled:false},select:{id:true,enabled:true}}));}
  @Delete('admin/locations/:id') @UseGuards(AdminGuard)
  async deleteLocation(@Param('id') id: string) {
    try {
      return await this.db.location.delete({ where: { id }, select: { id: true } });
    } catch (error) {
      const code = (error as { code?: string })?.code;
      if (code === 'P2003') throw new ConflictException('Reassign the location’s proxy servers before deleting it');
      if (code === 'P2025') throw new NotFoundException('Location no longer exists');
      throw error;
    }
  }
}
