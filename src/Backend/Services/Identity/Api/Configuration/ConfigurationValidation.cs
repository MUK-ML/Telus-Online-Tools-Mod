using MySqlConnector;

namespace Identity.Api.Configuration;

public static class ConfigurationValidation
{
    public static bool TryValidateLocalSmokeConnectionString(
        string? connectionString,
        out string diagnostic)
    {
        if (string.IsNullOrWhiteSpace(connectionString))
        {
            diagnostic = "ConnectionStrings:LocalSmoke is required for readiness.";
            return false;
        }

        MySqlConnectionStringBuilder settings;
        try
        {
            settings = new MySqlConnectionStringBuilder(connectionString);
        }
        catch (ArgumentException)
        {
            diagnostic = "ConnectionStrings:LocalSmoke is invalid.";
            return false;
        }
        catch (FormatException)
        {
            diagnostic = "ConnectionStrings:LocalSmoke is invalid.";
            return false;
        }

        var usesApprovedLocalEndpoint =
            (settings.Server == "127.0.0.1" && settings.Port == 3307)
            || (settings.Server.Equals("mysql-smoke", StringComparison.OrdinalIgnoreCase) && settings.Port == 3306);
        if (!usesApprovedLocalEndpoint || !string.IsNullOrEmpty(settings.Database))
        {
            diagnostic = "Local smoke settings must target the approved MySQL endpoint without an application database.";
            return false;
        }

        if (string.IsNullOrWhiteSpace(settings.UserID) || string.IsNullOrWhiteSpace(settings.Password))
        {
            diagnostic = "Local smoke database credentials are required.";
            return false;
        }

        diagnostic = string.Empty;
        return true;
    }
}
