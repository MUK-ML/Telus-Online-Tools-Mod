using Identity.Api.Configuration;

namespace Backend.UnitTests;

public sealed class ConfigurationValidationTests
{
    [Fact]
    public void MissingLocalSmokeConnectionString_IsRejectedWithSafeDiagnostic()
    {
        var isValid = ConfigurationValidation.TryValidateLocalSmokeConnectionString(null, out var diagnostic);

        Assert.False(isValid);
        Assert.Contains("ConnectionStrings:LocalSmoke", diagnostic);
    }

    [Fact]
    public void NonLocalConnectionString_IsRejectedWithoutEchoingCredentialsOrHost()
    {
        const string connectionString =
            "Server=client.invalid;Port=3306;User ID=local-user;Password=sensitive-secret;Database=client_db";

        var isValid = ConfigurationValidation.TryValidateLocalSmokeConnectionString(connectionString, out var diagnostic);

        Assert.False(isValid);
        Assert.Contains("approved MySQL endpoint", diagnostic);
        Assert.DoesNotContain("sensitive-secret", diagnostic);
        Assert.DoesNotContain("client.invalid", diagnostic);
        Assert.DoesNotContain("client_db", diagnostic);
    }
}
