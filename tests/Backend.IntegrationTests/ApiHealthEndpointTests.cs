using Microsoft.AspNetCore.Hosting;
using Microsoft.AspNetCore.Mvc.Testing;
using Microsoft.Extensions.Configuration;
using System.Net;

namespace Backend.IntegrationTests;

public sealed class ApiHealthEndpointTests
{
    [Fact]
    public async Task Liveness_RemainsAvailableWhenLocalSmokeDatabaseIsUnavailable()
    {
        using var factory = CreateFactory(
            "Server=127.0.0.1;Port=3307;User ID=unavailable-user;Password=invalid-local-test-password");
        using var client = factory.CreateClient();

        using var response = await client.GetAsync("/health/live");

        Assert.Equal(HttpStatusCode.OK, response.StatusCode);

        using var readinessResponse = await client.GetAsync("/health/ready");
        Assert.Equal(HttpStatusCode.ServiceUnavailable, readinessResponse.StatusCode);
    }

    [Fact]
    public async Task Readiness_WhenLocalSmokeConfigurationIsMissing_ReturnsServiceUnavailable()
    {
        using var factory = CreateFactory();
        using var client = factory.CreateClient();

        using var response = await client.GetAsync("/health/ready");

        Assert.Equal(HttpStatusCode.ServiceUnavailable, response.StatusCode);
    }

    [Fact]
    public async Task Readiness_WhenConfigurationTargetsAnotherDatabase_ReturnsSafeFailure()
    {
        const string connectionString =
            "Server=client.invalid;Port=3306;User ID=local-user;Password=sensitive-secret;Database=client_db";
        using var factory = CreateFactory(connectionString);
        using var client = factory.CreateClient();

        using var response = await client.GetAsync("/health/ready");
        var responseBody = await response.Content.ReadAsStringAsync();

        Assert.Equal(HttpStatusCode.ServiceUnavailable, response.StatusCode);
        Assert.DoesNotContain("sensitive-secret", responseBody);
        Assert.DoesNotContain("client.invalid", responseBody);
        Assert.DoesNotContain("client_db", responseBody);
    }

    [Fact]
    public async Task Readiness_WhenLocalSmokeDatabaseIsAvailable_ReturnsOk()
    {
        var connectionString = Environment.GetEnvironmentVariable("ConnectionStrings__LocalSmoke");
        if (string.IsNullOrWhiteSpace(connectionString))
        {
            throw new InvalidOperationException(
                "Set ConnectionStrings__LocalSmoke and start the approved db-smoke profile.");
        }

        using var factory = CreateFactory(connectionString);
        using var client = factory.CreateClient();

        using var response = await client.GetAsync("/health/ready");

        Assert.Equal(HttpStatusCode.OK, response.StatusCode);
    }

    [Fact]
    public async Task OpenApi_IsAvailableInDevelopment()
    {
        using var factory = CreateFactory(environment: "Development");
        using var client = factory.CreateClient();

        using var response = await client.GetAsync("/openapi/v1.json");

        Assert.Equal(HttpStatusCode.OK, response.StatusCode);
        Assert.Contains("application/json", response.Content.Headers.ContentType?.MediaType);
    }

    [Fact]
    public async Task OpenApi_IsNotExposedOutsideDevelopment()
    {
        using var factory = CreateFactory(environment: "Production");
        using var client = factory.CreateClient();

        using var response = await client.GetAsync("/openapi/v1.json");

        Assert.Equal(HttpStatusCode.NotFound, response.StatusCode);
    }

    private static WebApplicationFactory<Program> CreateFactory(
        string? localSmokeConnectionString = null,
        string environment = "Development")
    {
        return new WebApplicationFactory<Program>().WithWebHostBuilder(builder =>
        {
            builder.UseEnvironment(environment);
            builder.ConfigureAppConfiguration((_, configuration) =>
                configuration.AddInMemoryCollection(new Dictionary<string, string?>
                {
                    ["ConnectionStrings:LocalSmoke"] = localSmokeConnectionString ?? string.Empty
                }));
        });
    }
}
