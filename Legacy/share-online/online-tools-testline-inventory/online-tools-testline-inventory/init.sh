#!/bin/bash

# Load .env file and create build arguments
while IFS= read -r line; do
  build_args+="--build-arg $line "
done < .env

# Run docker build command with build arguments
docker build $build_args -t testline_inventory_app .

# Running the container using the above image
docker run -d  -p 8080:8080  -v '/Applications/XAMPP/htdocs/online-tools-testline-inventory':/var/www/html testline_inventory_app 