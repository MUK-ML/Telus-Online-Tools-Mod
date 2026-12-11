FROM mcr.microsoft.com/dotnet/sdk:10.0 AS build
WORKDIR /src

COPY ["src/Backend/Services/Identity/Api/Identity.Api.csproj", "src/Backend/Services/Identity/Api/"]
COPY ["src/Backend/Services/Identity/Application/Identity.Application.csproj", "src/Backend/Services/Identity/Application/"]
COPY ["src/Backend/Services/Identity/Domain/Identity.Domain.csproj", "src/Backend/Services/Identity/Domain/"]
COPY ["src/Backend/Services/Identity/Infrastructure/Identity.Infrastructure.csproj", "src/Backend/Services/Identity/Infrastructure/"]
RUN dotnet restore "src/Backend/Services/Identity/Api/Identity.Api.csproj"

COPY ["src/Backend/Services/Identity/", "src/Backend/Services/Identity/"]
RUN dotnet publish "src/Backend/Services/Identity/Api/Identity.Api.csproj" \
    --configuration Release \
    --output /app/publish \
    --no-restore \
    /p:UseAppHost=false

FROM mcr.microsoft.com/dotnet/aspnet:10.0 AS runtime
RUN apt-get update \
    && apt-get install --yes --no-install-recommends curl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=build /app/publish .

ENV ASPNETCORE_ENVIRONMENT=Production
ENV ASPNETCORE_HTTP_PORTS=8080

EXPOSE 8080
USER $APP_UID

HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD curl --fail --silent --show-error http://127.0.0.1:8080/health/live || exit 1

ENTRYPOINT ["dotnet", "Identity.Api.dll"]
