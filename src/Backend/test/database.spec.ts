import { ConfigService } from '@nestjs/config';
import { MysqlSmokeService } from '../src/database/mysql-smoke.service.js';
import mysql from 'mysql2/promise';
import { validateEnvironment } from '../src/common/environment.js';

vi.mock('mysql2/promise', () => ({
  default: {
    createPool: vi.fn(),
  },
}));

describe('MysqlSmokeService', () => {
  it('rejects a malformed PORT value', () => {
    expect(() => validateEnvironment({ PORT: 'abc' })).toThrow(
      'PORT must be an integer between 1 and 65535',
    );
  });
  it('returns no configuration when local smoke values are missing', () => {
    const config = new ConfigService({});
    const service = new MysqlSmokeService(config);

    expect(service.getConfiguration()).toBeUndefined();
  });

  it('builds configuration only from approved local smoke keys', () => {
    const config = new ConfigService({
      MYSQL_LOCAL_SMOKE_HOST: '127.0.0.1',
      MYSQL_LOCAL_SMOKE_PORT: '3306',
      MYSQL_LOCAL_SMOKE_DATABASE: 'online_tools_smoke',
      MYSQL_LOCAL_SMOKE_USER: 'root',
      MYSQL_LOCAL_SMOKE_PASSWORD: 'local-only',
    });
    const service = new MysqlSmokeService(config);

    expect(service.getConfiguration()).toEqual({
      host: '127.0.0.1',
      port: 3306,
      database: 'online_tools_smoke',
      user: 'root',
      password: 'local-only',
    });
  });

  it('executes only a schema-free SELECT 1 and closes the pool', async () => {
    const query = vi.fn().mockResolvedValue([[], []]);
    const end = vi.fn().mockResolvedValue(undefined);
    vi.mocked(mysql.createPool).mockReturnValue({ query, end } as never);

    const config = new ConfigService({
      MYSQL_LOCAL_SMOKE_HOST: '127.0.0.1',
      MYSQL_LOCAL_SMOKE_PORT: '3306',
      MYSQL_LOCAL_SMOKE_DATABASE: 'online_tools_smoke',
      MYSQL_LOCAL_SMOKE_USER: 'root',
      MYSQL_LOCAL_SMOKE_PASSWORD: 'local-only',
    });
    const service = new MysqlSmokeService(config);

    await expect(service.isReachable()).resolves.toBe(true);
    expect(query).toHaveBeenCalledWith('SELECT 1');
    expect(end).toHaveBeenCalledOnce();
  });

  it('returns false and closes the pool when smoke connectivity fails', async () => {
    const query = vi.fn().mockRejectedValue(new Error('connection failed'));
    const end = vi.fn().mockResolvedValue(undefined);
    vi.mocked(mysql.createPool).mockReturnValue({ query, end } as never);

    const config = new ConfigService({
      MYSQL_LOCAL_SMOKE_HOST: '127.0.0.1',
      MYSQL_LOCAL_SMOKE_PORT: '3306',
      MYSQL_LOCAL_SMOKE_DATABASE: 'online_tools_smoke',
      MYSQL_LOCAL_SMOKE_USER: 'root',
      MYSQL_LOCAL_SMOKE_PASSWORD: 'local-only',
    });

    await expect(new MysqlSmokeService(config).isReachable()).resolves.toBe(false);
    expect(query).toHaveBeenCalledWith('SELECT 1');
    expect(end).toHaveBeenCalledOnce();
  });
});
