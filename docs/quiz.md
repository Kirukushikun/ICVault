Q: Which environment is accessible only from your own machine, with no one else able to reach it?
a) Local
b) Local Network
c) Production
d) Staging
Answer: a
Explanation: A local environment runs only on your machine, which is why tools like Laragon and XAMPP are used for day-to-day development.
Difficulty: easy

Q: In production, a ____ or domain is used instead of typing a complex IP address and port.
Answer: subdomain
Explanation: A subdomain (e.g. app.yourcompany.com) points to the same address in a human-readable form.
Difficulty: easy

Q: You want to test your app on your phone while both devices are on the same WiFi. What should you open on the phone?
a) localhost:8000
b) Your computer's IP address and port, e.g. 192.168.1.5:8000
c) The production domain
d) The Laragon install folder
Answer: b
Explanation: On the phone, localhost refers to the phone itself, not your computer. Local network access works by using your machine's IP address and port.
Difficulty: medium

Q: Laragon and XAMPP are tools for running a ____ environment.
Answer: local
Difficulty: easy

Q: Which command creates a new Laravel project using Composer?
a) composer create-project laravel/laravel example-app
b) npm create laravel@latest example-app
c) php artisan new example-app
d) composer install laravel example-app
Answer: a
Explanation: composer create-project scaffolds a fresh Laravel app. The Laravel installer's "laravel new example-app" does the same job.
Difficulty: easy

Q: Command to create a new Laravel project named example-app using the Laravel installer: ____
Answer: laravel new example-app
Difficulty: easy

Q: In MVC, which part handles incoming requests and decides what to return?
a) Model
b) View
c) Controller
d) Migration
Answer: c
Explanation: The Controller receives the request, talks to Models for data, and returns a View or response.
Difficulty: easy

Q: In Laravel's MVC, the ____ represents your data and talks to the database table.
Answer: Model
Difficulty: easy

Q: In MVC, the ____ is the presentation layer (Blade templates) that the user sees.
Answer: View
Difficulty: easy

Q: Which of these is NOT a valid HTTP method for a route?
a) GET
b) POST
c) DELETE
d) CREATE
Answer: d
Explanation: Common methods are GET, POST, PUT/PATCH, and DELETE. "Create" is an action (usually done with POST), not an HTTP method.
Difficulty: easy

Q: Which HTTP method is normally used to submit a form that creates a new record?
a) GET
b) POST
c) DELETE
d) HEAD
Answer: b
Difficulty: easy

Q: In which file do you define web routes in a standard Laravel project?
Answer: routes/web.php
Difficulty: easy

Q: What is the purpose of a migration?
a) Version control for your database schema
b) Filling tables with fake data
c) Handling HTTP requests
d) Compiling Blade views
Answer: a
Explanation: Migrations describe table changes in code so the schema can be created, changed, and rolled back consistently across environments.
Difficulty: easy

Q: What is the purpose of a seeder?
a) Defining table columns
b) Populating the database with initial or test data
c) Clearing the cache
d) Generating the app key
Answer: b
Difficulty: easy

Q: Command to run all seeders: php artisan ____
Answer: db:seed
Difficulty: easy

Q: The ____ file stores environment-specific settings such as database credentials and APP_KEY, and should not be committed to Git.
Answer: .env
Explanation: Each environment (local, staging, production) has its own .env so the same codebase can run with different settings.
Difficulty: easy

Q: What does php artisan key:generate do?
a) Creates an SSH key for deployment
b) Sets a new random APP_KEY in your .env file
c) Generates a database password
d) Creates a new API token for users
Answer: b
Explanation: APP_KEY is used for encryption and session security. Without it, a fresh clone of the project will throw an error.
Difficulty: easy

Q: Type the command to generate the application key: ____
Answer: php artisan key:generate
Difficulty: easy

Q: What does php artisan migrate do?
a) Runs all pending migrations
b) Moves your project to production
c) Rolls back every migration
d) Seeds the database
Answer: a
Difficulty: easy

Q: Type the command to run all pending migrations: ____
Answer: php artisan migrate
Difficulty: easy

Q: What does php artisan migrate:refresh do?
a) Only runs new migrations
b) Rolls back all migrations, then runs them again
c) Drops all tables without using migration rollbacks, then migrates
d) Clears the application cache
Answer: b
Explanation: migrate:refresh runs the down() method of every migration, then migrate again. migrate:fresh instead drops all tables outright.
Difficulty: medium

Q: Type the command to roll back all migrations, re-run them, and run the seeders: ____
Answer: php artisan migrate:refresh --seed
Difficulty: medium

Q: Type the command to drop all tables, re-run all migrations, and run the seeders: ____
Answer: php artisan migrate:fresh --seed
Explanation: migrate:fresh drops every table instead of running each migration's down() method.
Difficulty: medium

Q: What does php artisan cache:clear do?
a) Deletes compiled Blade views
b) Flushes the application cache
c) Removes the cached routes file
d) Removes the cached config file
Answer: b
Difficulty: easy

Q: Type the command to clear the application cache: ____
Answer: php artisan cache:clear
Difficulty: easy

Q: What does php artisan config:clear do?
a) Clears the application cache store
b) Deletes compiled views
c) Removes the cached configuration file
d) Resets the .env file to defaults
Answer: c
Explanation: Laravel caches config for speed. After clearing, it reads config and .env values fresh.
Difficulty: easy

Q: Type the command to clear the cached configuration: ____
Answer: php artisan config:clear
Difficulty: easy

Q: You changed a value in .env but the app still uses the old value. Which command do you run first?
a) php artisan view:clear
b) php artisan route:clear
c) php artisan config:clear
d) php artisan migrate:fresh
Answer: c
Explanation: A stale cached config is the usual cause of .env changes not taking effect.
Difficulty: medium

Q: What does php artisan view:clear do?
a) Clears compiled Blade view files
b) Deletes your Blade templates
c) Flushes the application cache
d) Removes the route cache
Answer: a
Explanation: It deletes the compiled copies of your Blade templates, not the source files in resources/views.
Difficulty: easy

Q: Type the command to clear compiled views: ____
Answer: php artisan view:clear
Difficulty: easy

Q: What does php artisan route:clear do?
a) Deletes all routes from web.php
b) Removes the route cache file
c) Lists all registered routes
d) Clears compiled views
Answer: b
Explanation: After clearing, Laravel reads your route files again, which helps when a new route returns 404 because of a stale route cache.
Difficulty: easy

Q: Type the command to clear the route cache: ____
Answer: php artisan route:clear
Difficulty: easy

Q: You added a new route but it returns 404 even though it is in web.php. Which command do you run?
a) php artisan route:clear
b) php artisan key:generate
c) php artisan db:seed
d) php artisan view:clear
Answer: a
Difficulty: medium

Q: What is a Docker image?
a) A running instance of an application
b) A read-only template containing your app and everything it needs to run
c) A virtual machine with its own full operating system
d) A file that lists the ports your app uses
Answer: b
Explanation: An image is the blueprint. A container is what you get when you run it.
Difficulty: easy

Q: What is a Docker container?
a) A running instance created from an image
b) A saved backup of your database
c) A configuration file for your project
d) A remote server that hosts your images
Answer: a
Difficulty: easy

Q: You can start many ____ from a single image.
Answer: containers
Difficulty: easy

Q: Which file contains the step-by-step instructions for building an image?
a) docker-compose.yml
b) .env
c) Dockerfile
d) composer.json
Answer: c
Difficulty: easy

Q: What is docker-compose.yml (or compose.yaml) used for?
a) Defining and running multiple containers (app, database, etc.) as one project
b) Building a single image only
c) Installing Docker on the server
d) Storing your Laravel routes
Answer: a
Explanation: Compose lets you describe all your services, ports, volumes, and networks in one file and start them together with a single command.
Difficulty: easy

Q: In a compose file, the port mapping "8080:80" means:
a) Container port 8080 maps to host port 80
b) Host port 8080 maps to container port 80
c) Both ports must be 8080
d) The app runs on port 8080:80 inside the container
Answer: b
Explanation: The format is host:container. You visit port 8080 on the server, and traffic goes to port 80 inside the container.
Difficulty: medium

Q: Data written inside a container is lost when the container is removed, unless you use a ____.
Answer: volume
Explanation: Volumes keep data (like your database files) outside the container's lifecycle, so it survives removal and rebuilds.
Difficulty: medium

Q: Which command checks that Docker Compose is installed?
a) docker compose version
b) docker compose check
c) compose --installed
d) docker status
Answer: a
Difficulty: easy

Q: Type the command to check the installed Docker version: ____
Answer: docker --version
Difficulty: easy

Q: On Ubuntu Server, what is the recommended way to install Docker Engine?
a) Download an .exe installer
b) Add Docker's official apt repository, then install with apt
c) Copy the binaries from another server
d) Install Docker Desktop
Answer: b
Explanation: Docker's official repo gives you current versions, including the Compose plugin. The default Ubuntu repo packages are often outdated.
Difficulty: medium

Q: Type the command to install Docker Engine with the Compose plugin on Ubuntu (after adding the official repo): ____
Answer: sudo apt install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
Difficulty: hard

Q: Type the command to test that Docker works by running a tiny test container: ____
Answer: sudo docker run hello-world
Difficulty: easy

Q: You get "permission denied" when running docker commands without sudo. What is the usual fix?
a) Reinstall Docker
b) Add your user to the docker group, then log out and back in
c) Run chmod 777 on the whole server
d) Delete the docker.sock file
Answer: b
Explanation: The group change only applies to new sessions, which is why you must log out and SSH back in.
Difficulty: medium

Q: Type the command to add the current user to the docker group: ____
Answer: sudo usermod -aG docker $USER
Difficulty: hard

Q: What does docker compose up -d do?
a) Stops and removes all containers
b) Creates and starts the services in the background (detached)
c) Builds the image only, without starting anything
d) Deletes unused images
Answer: b
Explanation: Without -d, the containers run in your terminal and stop when you close the SSH session.
Difficulty: easy

Q: Type the command to start all services in the background: ____
Answer: docker compose up -d
Difficulty: easy

Q: What does docker compose down do?
a) Pauses containers without removing them
b) Stops and removes the containers and networks (volumes are kept by default)
c) Deletes your images and volumes
d) Restarts all services
Answer: b
Explanation: Your named volumes, and the data in them, survive a plain down. Only down -v removes them.
Difficulty: medium

Q: Type the command to stop and remove the containers of your project: ____
Answer: docker compose down
Difficulty: easy

Q: What is the danger of docker compose down -v?
a) It only shows verbose output
b) It also deletes the named volumes, which can erase your database data
c) It rebuilds all images
d) It stops only one container
Answer: b
Difficulty: medium

Q: Type the command to stop containers and also delete their volumes: ____
Answer: docker compose down -v
Difficulty: medium

Q: What is the difference between docker compose stop and docker compose down?
a) No difference
b) stop halts containers but keeps them, down removes them (and the network)
c) stop deletes volumes, down does not
d) down only works on one container
Answer: b
Difficulty: medium

Q: Type the command to list the running containers of your compose project: ____
Answer: docker compose ps
Difficulty: easy

Q: Type the command to list ALL containers on the server, including stopped ones: ____
Answer: docker ps -a
Difficulty: easy

Q: Type the command to list the images stored on the server: ____
Answer: docker images
Difficulty: easy

Q: Type the command to follow the live logs of your compose services: ____
Answer: docker compose logs -f
Difficulty: easy

Q: Your container keeps restarting or the site shows an error. What do you check first?
a) docker compose logs
b) docker compose down -v
c) Reinstall Docker
d) Delete the images
Answer: a
Explanation: Logs show the actual error. Deleting things before reading them removes the evidence.
Difficulty: easy

Q: Type the command to open a bash shell inside the running service named app: ____
Answer: docker compose exec app bash
Explanation: exec runs a command in an already running container. Use sh instead of bash if the image doesn't include bash.
Difficulty: medium

Q: Type the command to run php artisan migrate inside the service named app: ____
Answer: docker compose exec app php artisan migrate
Difficulty: medium

Q: You edited your Laravel code and the project uses a bind-mounted folder for the source. What do you need to do?
a) Nothing, the container sees the changed files
b) Rebuild the image
c) Run docker compose down -v
d) Reinstall Docker
Answer: a
Explanation: A bind mount shares the host folder with the container, so code changes show up immediately.
Difficulty: medium

Q: You changed the Dockerfile. What do you run?
a) docker compose restart
b) docker compose up -d --build
c) docker compose ps
d) docker compose logs
Answer: b
Explanation: Restart reuses the old image. You must rebuild so the image includes your Dockerfile changes.
Difficulty: medium

Q: Type the command to rebuild the images and restart the services in the background: ____
Answer: docker compose up -d --build
Difficulty: medium

Q: You changed docker-compose.yml (for example a port or an environment variable). What do you run?
a) docker compose restart
b) docker compose up -d
c) docker compose logs
d) Nothing, changes apply automatically
Answer: b
Explanation: up -d recreates only the services whose configuration changed. restart does not reload the compose file.
Difficulty: hard

Q: You changed the .env file used by your containers, and the app still shows the old values. What is the right fix?
a) docker compose restart
b) docker compose up -d (recreates the containers so they read the new values)
c) docker compose ps
d) Delete the .env and recreate it
Answer: b
Explanation: Environment variables are loaded when a container is created, so restart is not enough. If Laravel still serves stale values after that, also run config:clear inside the container.
Difficulty: hard

Q: Type the command to restart all services without recreating them: ____
Answer: docker compose restart
Difficulty: easy

Q: Type the command to download newer versions of the images used by your compose file: ____
Answer: docker compose pull
Explanation: pull only downloads the images. Run docker compose up -d afterwards to start containers from the new ones.
Difficulty: medium

Q: Type the command to remove unused containers, networks, and dangling images to free disk space: ____
Answer: docker system prune
Explanation: It asks for confirmation and does not remove volumes unless you add --volumes.
Difficulty: hard

Q: What is the main trade-off of caching?
a) Speed in exchange for the possibility of stale data
b) Security in exchange for storage space
c) Accuracy in exchange for code readability
d) Memory in exchange for faster deployments
Answer: a
Explanation: Cached data is served quickly but can be out of date until it expires or is invalidated.
Difficulty: easy

Q: What does Cache::remember('users.all', now()->addMinutes(30), fn () => User::all()) do?
a) Always runs the query and overwrites the cache
b) Returns the cached value if the key exists, otherwise runs the closure, stores the result, and returns it
c) Only reads from the cache and returns null if missing
d) Deletes the key after 30 minutes of inactivity
Answer: b
Explanation: The database is only queried on a cache miss, so most requests skip it entirely.
Difficulty: medium

Q: Type the method that removes a single key from the cache, for example when data changes: Cache::____('users.all')
Answer: forget
Difficulty: easy

Q: Type the code to remove the cache key users.all: ____
Answer: Cache::forget('users.all');
Difficulty: easy

Q: Which method retrieves a cached value only, with no fallback to run a query?
a) Cache::remember()
b) Cache::get()
c) Cache::forget()
d) Cache::has()
Answer: b
Explanation: Cache::get() returns null if the key is missing (or the default value you pass as the second argument).
Difficulty: easy

Q: Which method checks whether a key exists in the cache?
a) Cache::has()
b) Cache::exists()
c) Cache::check()
d) Cache::find()
Answer: a
Explanation: Cache::has() returns false if the key is missing or if its stored value is null.
Difficulty: medium

Q: TTL stands for ____ To ____.
Answer: Time To Live
Explanation: It's how long a cached key stays valid before it is automatically forgotten, even if you never call forget().
Difficulty: easy

Q: Which expression sets a cache expiration of 24 hours?
a) now()->addHours(24)
b) now()->hours(24)
c) time(24)
d) Cache::hours(24)
Answer: a
Difficulty: easy

Q: Type the code that expires a cache entry in 30 minutes (Carbon helper): ____
Answer: now()->addMinutes(30)
Difficulty: easy

Q: You just updated a user record, but the page still shows the old list from cache. What should the update code do?
a) Increase the TTL
b) Call Cache::forget() on the related key so the next request rebuilds it
c) Run php artisan migrate
d) Switch the cache store to file
Answer: b
Explanation: This is the cache-then-invalidate pattern: store it, serve it, and forget it when the underlying data changes.
Difficulty: medium

Q: In the cache-then-invalidate pattern, you should forget the related key after a create, update, or ____.
Answer: delete
Explanation: Any change that makes the cached result wrong should invalidate it.
Difficulty: medium

Q: Which .env variable sets the default cache store in Laravel 11 and newer?
a) CACHE_DRIVER
b) CACHE_STORE
c) CACHE_MODE
d) CACHE_TYPE
Answer: b
Explanation: Older Laravel versions used CACHE_DRIVER. Laravel 11 renamed it to CACHE_STORE.
Difficulty: medium

Q: Type the .env variable that selects the cache store in Laravel 11+: ____
Answer: CACHE_STORE
Difficulty: medium

Q: Which cache store is generally the most performant choice for production?
a) file
b) database
c) redis
d) array
Answer: c
Explanation: Redis keeps data in memory, so reads and writes are much faster than file or database stores.
Difficulty: easy

Q: Which cache store is fine for simple local development?
Answer: file
Explanation: It needs no extra services, which makes it convenient locally, though it is slower than Redis in production.
Difficulty: easy

Q: Write code that caches User::all() under the key users.all for 30 minutes and returns it.
```php
$users = Cache::remember('users.all', now()->addMinutes(30), function () {
    return User::all();
});
```
Difficulty: medium

Q: Which command flushes everything in the application cache at once?
a) php artisan config:clear
b) php artisan cache:clear
c) Cache::forget()
d) php artisan view:clear
Answer: b
Explanation: Cache::forget() removes one key. cache:clear empties the whole store.
Difficulty: easy

Q: What is Livewire?
a) A JavaScript framework that replaces Laravel's backend
b) A full-stack Laravel framework for building dynamic interfaces mostly in PHP, without writing much JavaScript
c) A CSS library for styling Blade views
d) A database query builder
Answer: b
Explanation: Components render on the server and update the page through AJAX requests, so you write PHP and Blade instead of a separate JS frontend.
Difficulty: easy

Q: Type the command to install Livewire in a Laravel project: ____
Answer: composer require livewire/livewire
Difficulty: easy

Q: Type the command to create a Livewire component named counter: ____
Answer: php artisan make:livewire counter
Difficulty: easy

Q: In Livewire 3, which namespace do generated component classes live in?
a) App\Http\Livewire
b) App\Livewire
c) App\Components
d) App\Http\Components
Answer: b
Explanation: Livewire 2 used App\Http\Livewire. Version 3 moved it to App\Livewire.
Difficulty: medium

Q: Which syntax renders a component named counter inside a Blade view?
a) <livewire:counter />
b) <x-counter />
c) @include('counter')
d) <component:counter />
Answer: a
Explanation: The @livewire('counter') directive does the same thing. <x-...> tags are for anonymous Blade components.
Difficulty: easy

Q: A Livewire component's Blade view must have a single ____ element.
Answer: root
Explanation: Livewire tracks and updates the DOM from one root element, so multiple top-level elements cause errors.
Difficulty: medium

Q: What is a public property in a Livewire component class?
a) A private value that never reaches the browser
b) State that is available in the view and kept in sync between the browser and server
c) A database column
d) A route parameter only
Answer: b
Difficulty: easy

Q: Why should you not store sensitive data (like secrets) in public properties?
a) They make the page load slower
b) Public properties are sent to the browser and can be tampered with by the user
c) They are deleted after each request
d) PHP does not allow it
Answer: b
Explanation: Public properties are serialized to the frontend. Treat them as untrusted input, and use the #[Locked] attribute when a value must not be changed from the client.
Difficulty: hard

Q: Which attribute prevents a public property from being modified from the browser?
Answer: #[Locked]
Difficulty: hard

Q: What does wire:click="save" do?
a) Submits the form through normal HTTP
b) Calls the save() method on the component when clicked
c) Saves data to localStorage
d) Adds a CSS class named save
Answer: b
Difficulty: easy

Q: Type the directive that binds an input to the public property $name: ____
Answer: wire:model="name"
Difficulty: easy

Q: In Livewire 3, what is the default behavior of wire:model?
a) It updates the server on every keystroke
b) It waits and sends the value with the next action, such as a button click or form submit
c) It never syncs to the server
d) It only works with checkboxes
Answer: b
Explanation: In Livewire 2 it was live by default. In Livewire 3 you add .live to update as the user types.
Difficulty: medium

Q: Type the modifier that makes wire:model update the server in real time (as the user types) in Livewire 3: wire:model.____
Answer: live
Difficulty: medium

Q: You have a search box that triggers a query on every keystroke and it hammers the server. What is the fix?
a) wire:model.live.debounce.500ms="search"
b) wire:model="search"
c) wire:poll
d) wire:ignore
Answer: a
Explanation: Debounce waits until the user stops typing for the given time before sending the request.
Difficulty: medium

Q: Which directive handles a form submission in a Livewire component?
a) wire:send
b) wire:post
c) wire:submit="save"
d) wire:form="save"
Answer: c
Explanation: In Livewire 3, wire:submit automatically prevents the browser's default form submission.
Difficulty: easy

Q: Which method runs once when a component is first initialized, and is commonly used to set initial property values?
a) render()
b) mount()
c) boot()
d) updated()
Answer: b
Difficulty: medium

Q: Which method returns the view for a component?
Answer: render
Difficulty: easy

Q: Which attribute adds validation rules directly to a property in Livewire 3?
a) #[Rule('required')] only
b) #[Validate('required|min:3')]
c) #[Required]
d) #[Check('required')]
Answer: b
Difficulty: medium

Q: Type the method that runs the validation rules inside a component action: $this->____();
Answer: validate
Difficulty: easy

Q: Which Blade directive displays the validation error for the name field?
a) @error('name') {{ $message }} @enderror
b) @validate('name')
c) @fail('name')
d) {{ $errors->name }}
Answer: a
Difficulty: easy

Q: When looping through items in a Livewire view, which attribute should you add to each item so the DOM updates correctly?
a) wire:id
b) wire:key
c) wire:loop
d) wire:track
Answer: b
Explanation: Without a unique wire:key, Livewire can mix up elements when the list changes.
Difficulty: medium

Q: Type the attribute that shows an element only while a request is in progress: wire:____
Answer: loading
Difficulty: easy

Q: How do you dispatch an event from a Livewire 3 component?
a) $this->emit('saved')
b) $this->dispatch('saved')
c) $this->fire('saved')
d) event('saved')
Answer: b
Explanation: emit() was Livewire 2. Livewire 3 uses dispatch().
Difficulty: medium

Q: Which attribute makes a component method listen for a dispatched event?
Answer: #[On('saved')]
Difficulty: hard

Q: Which trait do you add to a component to paginate Eloquent results?
a) Paginates
b) WithPagination
c) HasPages
d) UsesPagination
Answer: b
Difficulty: medium

Q: Which trait is required for file uploads in a Livewire component?
Answer: WithFileUploads
Difficulty: medium

Q: Which attribute enables SPA-style navigation (no full page reload) on a link in Livewire 3?
a) wire:link
b) wire:navigate
c) wire:route
d) wire:spa
Answer: b
Difficulty: medium

Q: Livewire 3 bundles Alpine.js. What does that mean for your layout?
a) You must load Alpine yourself
b) You don't need to load Alpine separately, and loading it twice can cause problems
c) Alpine is disabled by default
d) Alpine only works inside @push blocks
Answer: b
Difficulty: hard

Q: A Livewire action method like delete($id) is callable from the browser. What should you do inside it?
a) Nothing, Livewire handles permissions automatically
b) Authorize the user (for example with $this->authorize()) before deleting
c) Make the method private
d) Add wire:key to the button
Answer: b
Explanation: Public actions behave like endpoints. A user can call them with a different $id from the browser console, so always check permissions on the server.
Difficulty: hard

Q: After a Livewire component class is edited, you want to create the matching Blade view with the same command. Which statement is true about php artisan make:livewire counter?
a) It creates only the class
b) It creates both the component class and its Blade view
c) It creates only a route
d) It creates a migration
Answer: b
Difficulty: easy

Q: What is Livewire?
a) A JavaScript framework that replaces Laravel's backend
b) A full-stack Laravel framework for building dynamic interfaces mostly in PHP, without writing much JavaScript
c) A CSS library for styling Blade views
d) A database query builder
Answer: b
Explanation: Components render on the server and update the page through AJAX requests, so you write PHP and Blade instead of a separate JS frontend.
Difficulty: easy

Q: Type the command to install Livewire in a Laravel project: ____
Answer: composer require livewire/livewire
Difficulty: easy

Q: Type the command to create a Livewire component named counter: ____
Answer: php artisan make:livewire counter
Difficulty: easy

Q: In Livewire 3, which namespace do generated component classes live in?
a) App\Http\Livewire
b) App\Livewire
c) App\Components
d) App\Http\Components
Answer: b
Explanation: Livewire 2 used App\Http\Livewire. Version 3 moved it to App\Livewire.
Difficulty: medium

Q: Which syntax renders a component named counter inside a Blade view?
a) <livewire:counter />
b) <x-counter />
c) @include('counter')
d) <component:counter />
Answer: a
Explanation: The @livewire('counter') directive does the same thing. <x-...> tags are for anonymous Blade components.
Difficulty: easy

Q: A Livewire component's Blade view must have a single ____ element.
Answer: root
Explanation: Livewire tracks and updates the DOM from one root element, so multiple top-level elements cause errors.
Difficulty: medium

Q: What is a public property in a Livewire component class?
a) A private value that never reaches the browser
b) State that is available in the view and kept in sync between the browser and server
c) A database column
d) A route parameter only
Answer: b
Difficulty: easy

Q: Why should you not store sensitive data (like secrets) in public properties?
a) They make the page load slower
b) Public properties are sent to the browser and can be tampered with by the user
c) They are deleted after each request
d) PHP does not allow it
Answer: b
Explanation: Public properties are serialized to the frontend. Treat them as untrusted input, and use the #[Locked] attribute when a value must not be changed from the client.
Difficulty: hard

Q: Which attribute prevents a public property from being modified from the browser?
Answer: #[Locked]
Difficulty: hard

Q: What does wire:click="save" do?
a) Submits the form through normal HTTP
b) Calls the save() method on the component when clicked
c) Saves data to localStorage
d) Adds a CSS class named save
Answer: b
Difficulty: easy

Q: Type the directive that binds an input to the public property $name: ____
Answer: wire:model="name"
Difficulty: easy

Q: In Livewire 3, what is the default behavior of wire:model?
a) It updates the server on every keystroke
b) It waits and sends the value with the next action, such as a button click or form submit
c) It never syncs to the server
d) It only works with checkboxes
Answer: b
Explanation: In Livewire 2 it was live by default. In Livewire 3 you add .live to update as the user types.
Difficulty: medium

Q: Type the modifier that makes wire:model update the server in real time (as the user types) in Livewire 3: wire:model.____
Answer: live
Difficulty: medium

Q: You have a search box that triggers a query on every keystroke and it hammers the server. What is the fix?
a) wire:model.live.debounce.500ms="search"
b) wire:model="search"
c) wire:poll
d) wire:ignore
Answer: a
Explanation: Debounce waits until the user stops typing for the given time before sending the request.
Difficulty: medium

Q: Which directive handles a form submission in a Livewire component?
a) wire:send
b) wire:post
c) wire:submit="save"
d) wire:form="save"
Answer: c
Explanation: In Livewire 3, wire:submit automatically prevents the browser's default form submission.
Difficulty: easy

Q: Which method runs once when a component is first initialized, and is commonly used to set initial property values?
a) render()
b) mount()
c) boot()
d) updated()
Answer: b
Difficulty: medium

Q: Which method returns the view for a component?
Answer: render
Difficulty: easy

Q: Which attribute adds validation rules directly to a property in Livewire 3?
a) #[Rule('required')] only
b) #[Validate('required|min:3')]
c) #[Required]
d) #[Check('required')]
Answer: b
Difficulty: medium

Q: Type the method that runs the validation rules inside a component action: $this->____();
Answer: validate
Difficulty: easy

Q: Which Blade directive displays the validation error for the name field?
a) @error('name') {{ $message }} @enderror
b) @validate('name')
c) @fail('name')
d) {{ $errors->name }}
Answer: a
Difficulty: easy

Q: When looping through items in a Livewire view, which attribute should you add to each item so the DOM updates correctly?
a) wire:id
b) wire:key
c) wire:loop
d) wire:track
Answer: b
Explanation: Without a unique wire:key, Livewire can mix up elements when the list changes.
Difficulty: medium

Q: Type the attribute that shows an element only while a request is in progress: wire:____
Answer: loading
Difficulty: easy

Q: How do you dispatch an event from a Livewire 3 component?
a) $this->emit('saved')
b) $this->dispatch('saved')
c) $this->fire('saved')
d) event('saved')
Answer: b
Explanation: emit() was Livewire 2. Livewire 3 uses dispatch().
Difficulty: medium

Q: Which attribute makes a component method listen for a dispatched event?
Answer: #[On('saved')]
Difficulty: hard

Q: Which trait do you add to a component to paginate Eloquent results?
a) Paginates
b) WithPagination
c) HasPages
d) UsesPagination
Answer: b
Difficulty: medium

Q: Which trait is required for file uploads in a Livewire component?
Answer: WithFileUploads
Difficulty: medium

Q: Which attribute enables SPA-style navigation (no full page reload) on a link in Livewire 3?
a) wire:link
b) wire:navigate
c) wire:route
d) wire:spa
Answer: b
Difficulty: medium

Q: Livewire 3 bundles Alpine.js. What does that mean for your layout?
a) You must load Alpine yourself
b) You don't need to load Alpine separately, and loading it twice can cause problems
c) Alpine is disabled by default
d) Alpine only works inside @push blocks
Answer: b
Difficulty: hard

Q: A Livewire action method like delete($id) is callable from the browser. What should you do inside it?
a) Nothing, Livewire handles permissions automatically
b) Authorize the user (for example with $this->authorize()) before deleting
c) Make the method private
d) Add wire:key to the button
Answer: b
Explanation: Public actions behave like endpoints. A user can call them with a different $id from the browser console, so always check permissions on the server.
Difficulty: hard

Q: After a Livewire component class is edited, you want to create the matching Blade view with the same command. Which statement is true about php artisan make:livewire counter?
a) It creates only the class
b) It creates both the component class and its Blade view
c) It creates only a route
d) It creates a migration
Answer: b
Difficulty: easy

Q: What is Livewire?
a) A JavaScript framework that replaces Laravel's backend
b) A full-stack Laravel framework for building dynamic interfaces mostly in PHP, without writing much JavaScript
c) A CSS library for styling Blade views
d) A database query builder
Answer: b
Explanation: Components render on the server and update the page through AJAX requests, so you write PHP and Blade instead of a separate JS frontend.
Difficulty: easy

Q: Type the command to install Livewire in a Laravel project: ____
Answer: composer require livewire/livewire
Difficulty: easy

Q: Type the command to create a Livewire component named counter: ____
Answer: php artisan make:livewire counter
Difficulty: easy

Q: In Livewire 3, which namespace do generated component classes live in?
a) App\Http\Livewire
b) App\Livewire
c) App\Components
d) App\Http\Components
Answer: b
Explanation: Livewire 2 used App\Http\Livewire. Version 3 moved it to App\Livewire.
Difficulty: medium

Q: Which syntax renders a component named counter inside a Blade view?
a) <livewire:counter />
b) <x-counter />
c) @include('counter')
d) <component:counter />
Answer: a
Explanation: The @livewire('counter') directive does the same thing. <x-...> tags are for anonymous Blade components.
Difficulty: easy

Q: A Livewire component's Blade view must have a single ____ element.
Answer: root
Explanation: Livewire tracks and updates the DOM from one root element, so multiple top-level elements cause errors.
Difficulty: medium

Q: What is a public property in a Livewire component class?
a) A private value that never reaches the browser
b) State that is available in the view and kept in sync between the browser and server
c) A database column
d) A route parameter only
Answer: b
Difficulty: easy

Q: Why should you not store sensitive data (like secrets) in public properties?
a) They make the page load slower
b) Public properties are sent to the browser and can be tampered with by the user
c) They are deleted after each request
d) PHP does not allow it
Answer: b
Explanation: Public properties are serialized to the frontend. Treat them as untrusted input, and use the #[Locked] attribute when a value must not be changed from the client.
Difficulty: hard

Q: Which attribute prevents a public property from being modified from the browser?
Answer: #[Locked]
Difficulty: hard

Q: What does wire:click="save" do?
a) Submits the form through normal HTTP
b) Calls the save() method on the component when clicked
c) Saves data to localStorage
d) Adds a CSS class named save
Answer: b
Difficulty: easy

Q: Type the directive that binds an input to the public property $name: ____
Answer: wire:model="name"
Difficulty: easy

Q: In Livewire 3, what is the default behavior of wire:model?
a) It updates the server on every keystroke
b) It waits and sends the value with the next action, such as a button click or form submit
c) It never syncs to the server
d) It only works with checkboxes
Answer: b
Explanation: In Livewire 2 it was live by default. In Livewire 3 you add .live to update as the user types.
Difficulty: medium

Q: Type the modifier that makes wire:model update the server in real time (as the user types) in Livewire 3: wire:model.____
Answer: live
Difficulty: medium

Q: You have a search box that triggers a query on every keystroke and it hammers the server. What is the fix?
a) wire:model.live.debounce.500ms="search"
b) wire:model="search"
c) wire:poll
d) wire:ignore
Answer: a
Explanation: Debounce waits until the user stops typing for the given time before sending the request.
Difficulty: medium

Q: Which directive handles a form submission in a Livewire component?
a) wire:send
b) wire:post
c) wire:submit="save"
d) wire:form="save"
Answer: c
Explanation: In Livewire 3, wire:submit automatically prevents the browser's default form submission.
Difficulty: easy

Q: Which method runs once when a component is first initialized, and is commonly used to set initial property values?
a) render()
b) mount()
c) boot()
d) updated()
Answer: b
Difficulty: medium

Q: Which method returns the view for a component?
Answer: render
Difficulty: easy

Q: Which attribute adds validation rules directly to a property in Livewire 3?
a) #[Rule('required')] only
b) #[Validate('required|min:3')]
c) #[Required]
d) #[Check('required')]
Answer: b
Difficulty: medium

Q: Type the method that runs the validation rules inside a component action: $this->____();
Answer: validate
Difficulty: easy

Q: Which Blade directive displays the validation error for the name field?
a) @error('name') {{ $message }} @enderror
b) @validate('name')
c) @fail('name')
d) {{ $errors->name }}
Answer: a
Difficulty: easy

Q: When looping through items in a Livewire view, which attribute should you add to each item so the DOM updates correctly?
a) wire:id
b) wire:key
c) wire:loop
d) wire:track
Answer: b
Explanation: Without a unique wire:key, Livewire can mix up elements when the list changes.
Difficulty: medium

Q: Type the attribute that shows an element only while a request is in progress: wire:____
Answer: loading
Difficulty: easy

Q: How do you dispatch an event from a Livewire 3 component?
a) $this->emit('saved')
b) $this->dispatch('saved')
c) $this->fire('saved')
d) event('saved')
Answer: b
Explanation: emit() was Livewire 2. Livewire 3 uses dispatch().
Difficulty: medium

Q: Which attribute makes a component method listen for a dispatched event?
Answer: #[On('saved')]
Difficulty: hard

Q: Which trait do you add to a component to paginate Eloquent results?
a) Paginates
b) WithPagination
c) HasPages
d) UsesPagination
Answer: b
Difficulty: medium

Q: Which trait is required for file uploads in a Livewire component?
Answer: WithFileUploads
Difficulty: medium

Q: Which attribute enables SPA-style navigation (no full page reload) on a link in Livewire 3?
a) wire:link
b) wire:navigate
c) wire:route
d) wire:spa
Answer: b
Difficulty: medium

Q: Livewire 3 bundles Alpine.js. What does that mean for your layout?
a) You must load Alpine yourself
b) You don't need to load Alpine separately, and loading it twice can cause problems
c) Alpine is disabled by default
d) Alpine only works inside @push blocks
Answer: b
Difficulty: hard

Q: A Livewire action method like delete($id) is callable from the browser. What should you do inside it?
a) Nothing, Livewire handles permissions automatically
b) Authorize the user (for example with $this->authorize()) before deleting
c) Make the method private
d) Add wire:key to the button
Answer: b
Explanation: Public actions behave like endpoints. A user can call them with a different $id from the browser console, so always check permissions on the server.
Difficulty: hard

Q: After a Livewire component class is edited, you want to create the matching Blade view with the same command. Which statement is true about php artisan make:livewire counter?
a) It creates only the class
b) It creates both the component class and its Blade view
c) It creates only a route
d) It creates a migration
Answer: b
Difficulty: easy