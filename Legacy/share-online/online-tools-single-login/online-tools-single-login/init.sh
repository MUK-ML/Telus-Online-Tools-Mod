while IFS= read -r line; do
  build_args+="--build-arg $line "
done < .env

docker build $build_args -t single_login_app .
docker run -d  -p 80:8080 -v '/Applications/XAMPP/htdocs/online-tools-single-login':/var/www/html single_login_app 
