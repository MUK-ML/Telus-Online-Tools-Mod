using Identity.Api;
using Identity.Api.Health;
using Identity.Api.OpenApi;
using Identity.Api.Observability;

var builder = WebApplication.CreateBuilder(args);

builder.Logging.AddFoundationLogging();
builder.Services.AddApiServices();
builder.Services.AddFoundationOpenApi();

var app = builder.Build();

app.UseExceptionHandler();
app.MapControllers();
app.MapFoundationHealthChecks();
app.MapFoundationOpenApi();

app.Run();

public partial class Program
{
}
