# The Human Codex

The Human Codex is a web application designed to help users document and share their life experiences, or "moments," on a personal, map-based timeline. It provides a platform for users to connect with each other, share their journeys, and maintain a digital archive of their significant life events. The application is built with Laravel and runs in a Dockerized environment.

## Key Features

*   **Timeline & Moments**: Create, view, and manage posts with text, images, and YouTube links.
*   **Interactive Map**: View your own and your connections' moments plotted on an interactive map.
*   **Social Connections**: Send, receive, and manage connection requests to build your network.
*   **Categorization**: Organize connections and posts into custom categories.
*   **GDPR Compliance Tools**: Users can access, download, and delete their personal data.
*   **Admin Panel**: Administrative interface for managing post and connection categories.

## Prerequisites

Before you begin, ensure you have the following installed on your system:
*   [Docker](https://www.docker.com/get-started)
*   [Docker Compose](https://docs.docker.com/compose/install/)
*   [Make](https://www.gnu.org/software/make/) (optional, for convenience)

## Setup and Installation

Follow these steps to get your local development environment set up and running.

### 1. Clone the Repository
First, clone this repository to your local machine:
```bash
git clone <repository-url>
cd <repository-directory>
```

### 2. Configure Environment Variables
The application uses a `.env` file for environment-specific configuration. Copy the example file to create your own configuration:
```bash
cp src/.env.example src/.env
```
Review the `src/.env` file and update the database credentials (`DB_USERNAME`, `DB_PASSWORD`) and other settings as needed. The default values are configured to work with the provided `docker-compose.yml`.

### 3. Build and Start the Docker Containers
You can build and start the application containers using `docker-compose`.

To run in the foreground (useful for initial setup and debugging):
```bash
docker-compose build && docker-compose up
```

To run in the background (detached mode):
```bash
docker-compose build && docker-compose up -d
```

### 4. Install Dependencies
Once the containers are running, you need to install the PHP and Node.js dependencies.

**Install NPM packages:**
```bash
docker-compose run --rm npm install
```

**Install Composer packages:**
```bash
docker-compose exec php composer install
```

### 5. Set Up the Application
With the dependencies installed, run the following commands inside the `php` container to finalize the setup.

**Generate Application Key:**
```bash
docker-compose exec php php artisan key:generate
```

**Run Database Migrations:**
This will create all the necessary tables in your database.
```bash
docker-compose exec php php artisan migrate
```

**Install Passport for API Authentication:**
This sets up the tables and keys required for OAuth2.
```bash
docker-compose exec php php artisan passport:install
```

### 6. Access the Application
You should now be able to access the application in your web browser. By default, it is available at:
*   **Application**: [http://localhost:8080](http://localhost:8080)
*   **Adminer** (Database Management): [http://localhost:8082](http://localhost:8082)

The default admin login can be found by checking the database seeder files.

## Available Commands

### Make Commands
The `makeFile` provides convenient shortcuts for common Docker commands.
*   `make createcontainer`: Builds and starts the containers in detached mode.

### Testing
To run the PHPUnit test suite, execute the following command:
```bash
docker-compose exec php ./vendor/bin/phpunit
```

### Backups
To create a full backup of the application (database and files), run:
```bash
docker-compose run --rm artisan backup:run
```

## Troubleshooting

### Database Connection Issues
If you encounter a "MySQL access denied" error, it may be related to how Docker networking resolves the host. The following article provides a good overview of the problem and potential solutions:

[Docker Mysql Access Denied for user '172.17.0.1' (using password: YES)](https://medium.com/tech-learn-share/docker-mysql-access-denied-for-user-172-17-0-1-using-password-yes-c5eadad582d3)

Typically, ensure your `.env` file's `DB_HOST` is set to the name of the database service in `docker-compose.yml` (e.g., `db`).