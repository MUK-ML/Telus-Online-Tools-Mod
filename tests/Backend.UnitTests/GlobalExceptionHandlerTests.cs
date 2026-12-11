using Identity.Api.Errors;
using Microsoft.AspNetCore.Http;
using Microsoft.Extensions.Logging.Abstractions;
using System.Text.Json;

namespace Backend.UnitTests;

public sealed class GlobalExceptionHandlerTests
{
    [Fact]
    public async Task UnhandledException_ReturnsProblemDetailsWithoutExceptionData()
    {
        var context = new DefaultHttpContext();
        context.Request.Path = "/api/v1/test";
        context.Request.Headers.Accept = "text/html";
        context.Response.Body = new MemoryStream();

        var handler = new GlobalExceptionHandler(NullLogger<GlobalExceptionHandler>.Instance);

        var handled = await handler.TryHandleAsync(
            context,
            new InvalidOperationException("sensitive-secret stack-marker"),
            CancellationToken.None);

        Assert.True(handled);
        Assert.Equal(StatusCodes.Status500InternalServerError, context.Response.StatusCode);
        Assert.Equal("application/problem+json", context.Response.ContentType);

        context.Response.Body.Position = 0;
        using var document = await JsonDocument.ParseAsync(context.Response.Body);
        var problem = document.RootElement;
        Assert.Equal(StatusCodes.Status500InternalServerError, problem.GetProperty("status").GetInt32());
        Assert.Equal("/api/v1/test", problem.GetProperty("instance").GetString());
        Assert.False(string.IsNullOrWhiteSpace(problem.GetProperty("type").GetString()));
        Assert.False(string.IsNullOrWhiteSpace(problem.GetProperty("title").GetString()));
        Assert.False(problem.TryGetProperty("detail", out _));

        var responseBody = document.RootElement.GetRawText();
        Assert.DoesNotContain("sensitive-secret", responseBody);
        Assert.DoesNotContain("stack-marker", responseBody);
    }
}
