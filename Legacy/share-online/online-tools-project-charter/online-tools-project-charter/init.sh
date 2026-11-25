#!/bin/bash

# Load .env file and create build arguments
while IFS= read -r line; do
  build_args+="--build-arg $line "
done < .env

# Run docker build command with build arguments
docker build $build_args -t project_charter_app .

# Running the container using the above image
docker run -d  -p 8081:8080  -v '/Applications/XAMPP/htdocs/online-tools-project-charter':/var/www/html project_charter_app 