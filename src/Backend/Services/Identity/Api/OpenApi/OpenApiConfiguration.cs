namespace Identity.Api.OpenApi;

public static class OpenApiConfiguration
{
    public static IServiceCollection AddFoundationOpenApi(this IServiceCollection services)
    {
        services.AddOpenApi("v1");
        return services;
    }

    public static WebApplication MapFoundationOpenApi(this WebApplication app)
    {
        if (app.Environment.IsDevelopment())
        {
            app.MapOpenApi("/openapi/{documentName}.json");
        }

        return app;
    }
}
