import { Controller, Get, HttpStatus, Res } from '@nestjs/common';
import type { Response } from 'express';
import { MysqlSmokeService } from '../database/mysql-smoke.service.js';

@Controller('health')
export class HealthController {
  constructor(private readonly mysqlSmoke: MysqlSmokeService) {}

  @Get('live')
  live(): { status: 'ok' } {
    return { status: 'ok' };
  }

  @Get('ready')
  async ready(@Res({ passthrough: true }) response: Response) {
    const reachable = await this.mysqlSmoke.isReachable();
    if (!reachable) {
      response.status(HttpStatus.SERVICE_UNAVAILABLE);
      return { status: 'unavailable' };
    }
    return { status: 'ok' };
  }
}
