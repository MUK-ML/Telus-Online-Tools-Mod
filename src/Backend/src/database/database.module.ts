import { Module } from '@nestjs/common';
import { MysqlSmokeService } from './mysql-smoke.service.js';

@Module({
  providers: [MysqlSmokeService],
  exports: [MysqlSmokeService],
})
export class DatabaseModule {}
