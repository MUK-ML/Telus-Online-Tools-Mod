import { Injectable, Logger } from '@nestjs/common';
import { ConfigService } from '@nestjs/config';
import mysql, { type Pool } from 'mysql2/promise';

export type MysqlSmokeConfiguration = {
  host: string;
  port: number;
  database: string;
  user: string;
  password: string;
};

@Injectable()
export class MysqlSmokeService {
  private readonly logger = new Logger(MysqlSmokeService.name);

  constructor(private readonly config: ConfigService) {}

  getConfiguration(): MysqlSmokeConfiguration | undefined {
    const host = this.config.get<string>('MYSQL_LOCAL_SMOKE_HOST');
    const port = Number(this.config.get<string>('MYSQL_LOCAL_SMOKE_PORT'));
    const database = this.config.get<string>('MYSQL_LOCAL_SMOKE_DATABASE');
    const user = this.config.get<string>('MYSQL_LOCAL_SMOKE_USER');
    const password = this.config.get<string>('MYSQL_LOCAL_SMOKE_PASSWORD');

    if (!host || !port || !database || !user || !password) {
      return undefined;
    }

    return { host, port, database, user, password };
  }

  async isReachable(): Promise<boolean> {
    const configuration = this.getConfiguration();
    if (!configuration) {
      return false;
    }

    let pool: Pool | undefined;
    try {
      pool = mysql.createPool({
        host: configuration.host,
        port: configuration.port,
        database: configuration.database,
        user: configuration.user,
        password: configuration.password,
        connectionLimit: 1,
      });
      await pool.query('SELECT 1');
      return true;
    } catch {
      this.logger.warn('Local MySQL smoke connectivity check failed');
      return false;
    } finally {
      if (pool) {
        await pool.end();
      }
    }
  }
}
