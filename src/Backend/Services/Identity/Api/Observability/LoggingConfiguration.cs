namespace Identity.Api.Observability;

public static class LoggingConfiguration
{
    public static ILoggingBuilder AddFoundationLogging(this ILoggingBuilder logging)
    {
        logging.ClearProviders();
        logging.AddJsonConsole(options =>
        {
            options.IncludeScopes = true;
            options.UseUtcTimestamp = true;
        });

        return logging;
    }
}
