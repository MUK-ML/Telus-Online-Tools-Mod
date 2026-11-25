#!/bin/bash

# Load .env file and create build arguments
while IFS= read -r line; do
  build_args+="--build-arg $line "
done < .env

# Run docker build command with build arguments
docker build $build_args -t postlaunch_app .

# Running the container using the above image
docker run -d  -p 8080:8080  -v '/Applications/XAMPP/htdocs/online-tools-postlaunch':/var/www/html postlaunch_app 