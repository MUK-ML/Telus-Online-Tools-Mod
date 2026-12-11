using Dapper;
using Identity.Api.Configuration;
using Identity.Infrastructure.Data;
using Microsoft.Extensions.Diagnostics.HealthChecks;
using MySqlConnector;

namespace Identity.Api.Health;

public sealed class LocalSmokeReadinessHealthCheck : IHealthCheck
{
    private readonly IConfiguration _configuration;
    private readonly ILogger<LocalSmokeReadinessHealthCheck> _logger;

    public LocalSmokeReadinessHealthCheck(
        IConfiguration configuration,
        ILogger<LocalSmokeReadinessHealthCheck> logger)
    {
        _configuration = configuration;
        _logger = logger;
    }

    public async Task<HealthCheckResult> CheckHealthAsync(
        HealthCheckContext context,
        CancellationToken cancellationToken = default)
    {
        var connectionString = _configuration.GetConnectionString("LocalSmoke");
        if (connectionString is null)
        {
            const string diagnostic = "ConnectionStrings:LocalSmoke is required for readiness.";
            _logger.LogWarning("Local MySQL readiness configuration is invalid: {Diagnostic}", diagnostic);
            return HealthCheckResult.Unhealthy(diagnostic);
        }

        if (!ConfigurationValidation.TryValidateLocalSmokeConnectionString(connectionString, out var validationDiagnostic))
        {
            _logger.LogWarning(
                "Local MySQL readiness configuration is invalid: {Diagnostic}",
                validationDiagnostic);
            return HealthCheckResult.Unhealthy(validationDiagnostic);
        }

        try
        {
            await using var connection =
                await new MySqlConnectionFactory(connectionString).OpenConnectionAsync(cancellationToken);
            var result = await connection.ExecuteScalarAsync<int>(
                new CommandDefinition("SELECT 1", cancellationToken: cancellationToken));

            return result == 1
                ? HealthCheckResult.Healthy()
                : HealthCheckResult.Unhealthy("Local MySQL readiness check returned an unexpected result.");
        }
        catch (MySqlException)
        {
            _logger.LogWarning("Local MySQL readiness dependency is unavailable.");
            return HealthCheckResult.Unhealthy("Local MySQL readiness dependency is unavailable.");
        }
        catch (TimeoutException)
        {
            _logger.LogWarning("Local MySQL readiness dependency timed out.");
            return HealthCheckResult.Unhealthy("Local MySQL readiness dependency timed out.");
        }
    }
}
