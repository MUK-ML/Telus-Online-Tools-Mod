using Identity.Api.Errors;
using Identity.Api.Health;

namespace Identity.Api;

public static class DependencyInjection
{
    public static IServiceCollection AddApiServices(this IServiceCollection services)
    {
        services.AddControllers();
        services.AddProblemDetails();
        services.AddExceptionHandler<GlobalExceptionHandler>();
        services.AddFoundationHealthChecks();

        return services;
    }
}
