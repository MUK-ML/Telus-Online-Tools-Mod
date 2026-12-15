import {
  ArgumentsHost,
  Catch,
  ExceptionFilter,
  HttpException,
  HttpStatus,
  Logger,
} from '@nestjs/common';

@Catch()
export class ProblemDetailsExceptionFilter implements ExceptionFilter {
  private readonly logger = new Logger(ProblemDetailsExceptionFilter.name);

  catch(exception: unknown, host: ArgumentsHost): void {
    const ctx = host.switchToHttp();
    const response = ctx.getResponse();
    const request = ctx.getRequest();
    const status =
      exception instanceof HttpException
        ? exception.getStatus()
        : HttpStatus.INTERNAL_SERVER_ERROR;

    if (status >= 500) {
      this.logger.error(
        `Unhandled error type=${exception instanceof Error ? exception.constructor.name : 'Unknown'} trace=${request?.headers?.['x-request-id'] ?? 'none'}`,
      );
    }

    response.status(status).json({
      type: 'about:blank',
      title:
        exception instanceof HttpException
          ? exception.name
          : 'Internal Server Error',
      status,
      instance: request?.url ?? '/',
    });
  }
}
