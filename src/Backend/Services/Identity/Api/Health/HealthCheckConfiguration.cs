using Identity.Api.Health;
using Microsoft.AspNetCore.Diagnostics.HealthChecks;
using Microsoft.Extensions.Diagnostics.HealthChecks;

namespace Identity.Api.Health;

public static class HealthCheckConfiguration
{
    public static IServiceCollection AddFoundationHealthChecks(this IServiceCollection services)
    {
        services
            .AddHealthChecks()
            .AddCheck<LocalSmokeReadinessHealthCheck>(
                "local-smoke-database",
                tags: new[] { "ready" });

        return services;
    }

    public static IEndpointRouteBuilder MapFoundationHealthChecks(this IEndpointRouteBuilder endpoints)
    {
        endpoints.MapHealthChecks(
            "/health/live",
            new HealthCheckOptions
            {
                Predicate = _ => false
            });
        endpoints.MapHealthChecks(
            "/health/ready",
            new HealthCheckOptions
            {
                Predicate = check => check.Tags.Contains("ready")
            });

        return endpoints;
    }
}
