using Identity.Infrastructure.Data;
using Dapper;
using MySqlConnector;

namespace Backend.IntegrationTests;

public sealed class MySqlAccessTests
{
    [Fact]
    public async Task LocalSmokeQuery_UsesLoopbackAndDoesNotCreateTables()
    {
        var connectionString = Environment.GetEnvironmentVariable("ConnectionStrings__LocalSmoke");
        if (string.IsNullOrWhiteSpace(connectionString))
        {
            throw new InvalidOperationException(
                "Set ConnectionStrings__LocalSmoke to the approved local smoke database connection string.");
        }

        var settings = new MySqlConnectionStringBuilder(connectionString);
        Assert.Equal("127.0.0.1", settings.Server);
        Assert.Equal(3307U, settings.Port);
        Assert.True(string.IsNullOrEmpty(settings.Database), "The smoke connection must not select an application database.");

        var connectionFactory = new MySqlConnectionFactory(connectionString);
        await using var connection = await connectionFactory.OpenConnectionAsync();

        Assert.Equal(1, await connection.ExecuteScalarAsync<int>("SELECT 1"));

        var tableCount = await connection.ExecuteScalarAsync<int>(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()");
        Assert.Equal(0, tableCount);
    }
}
