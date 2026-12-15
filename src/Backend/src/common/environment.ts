export type Environment = {
  NODE_ENV?: 'development' | 'test' | 'production';
  PORT?: number;
  MYSQL_LOCAL_SMOKE_HOST?: string;
  MYSQL_LOCAL_SMOKE_PORT?: number;
  MYSQL_LOCAL_SMOKE_DATABASE?: string;
  MYSQL_LOCAL_SMOKE_USER?: string;
  MYSQL_LOCAL_SMOKE_PASSWORD?: string;
};

export function validateEnvironment(config: Record<string, unknown>): Environment {
  if (config.PORT !== undefined && config.PORT !== '') {
    const port = Number(config.PORT);
    if (!Number.isInteger(port) || port < 1 || port > 65535) {
      throw new Error('PORT must be an integer between 1 and 65535');
    }
  }

  return {
    NODE_ENV:
      config.NODE_ENV === 'production' ||
      config.NODE_ENV === 'test'
        ? (config.NODE_ENV as 'production' | 'test')
        : 'development',
    PORT: config.PORT ? Number(config.PORT) : undefined,
    MYSQL_LOCAL_SMOKE_HOST:
      typeof config.MYSQL_LOCAL_SMOKE_HOST === 'string'
        ? config.MYSQL_LOCAL_SMOKE_HOST
        : undefined,
    MYSQL_LOCAL_SMOKE_PORT: config.MYSQL_LOCAL_SMOKE_PORT
      ? Number(config.MYSQL_LOCAL_SMOKE_PORT)
      : undefined,
    MYSQL_LOCAL_SMOKE_DATABASE:
      typeof config.MYSQL_LOCAL_SMOKE_DATABASE === 'string'
        ? config.MYSQL_LOCAL_SMOKE_DATABASE
        : undefined,
    MYSQL_LOCAL_SMOKE_USER:
      typeof config.MYSQL_LOCAL_SMOKE_USER === 'string'
        ? config.MYSQL_LOCAL_SMOKE_USER
        : undefined,
    MYSQL_LOCAL_SMOKE_PASSWORD:
      typeof config.MYSQL_LOCAL_SMOKE_PASSWORD === 'string'
        ? config.MYSQL_LOCAL_SMOKE_PASSWORD
        : undefined,
  };
}
