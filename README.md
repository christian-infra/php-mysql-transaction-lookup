# PHP + MySQL Transaction Lookup

A self-directed engineering lab for developing practical skills in application development, database administration, infrastructure, and technical support. The project uses a Windows-hosted Apache/PHP/MySQL stack to provide a transaction lookup dashboard and is being expanded to support transaction reporting.

## Current functionality

- HTML/CSS/JavaScript dashboard served by Apache.
- JavaScript Fetch API calls to a PHP endpoint that returns JSON.
- Transaction-number lookups using parameterized MySQLi prepared statements.
- Transaction listings ordered by date, with client-side status filtering and summary metrics.
- PHP-based utility for generating and inserting synthetic transaction records.
- External database configuration stored outside the web directory.
- Separation of the Git source repository from the deployed application.

Additional hands-on work has included MySQL database exports and imports, user account and privilege management, and development of SQL aggregation queries through phpMyAdmin.

## Lab environment

| Component | Purpose |
| --- | --- |
| Hyper-V | Virtualization and lab networking |
| Windows Server 2019 | Host operating system for the application and database |
| WampServer / Apache | Web server and PHP execution environment |
| PHP / MySQLi | Backend application logic and database interaction |
| MySQL | Relational database storage, retrieval, and aggregation |
| phpMyAdmin | Database administration, SQL development, and backup/restore exercises |
| HTML, CSS, JavaScript | Browser-based interface and HTTP requests |
| Git / GitHub | Source control and project documentation |
| Ubuntu / Nginx | Existing lab VM; reverse proxy integration is planned |

## Application architecture

```text
Browser (HTML/CSS/JavaScript)
    | HTTP GET /pmiproject/api/transactions.php?trans_num=1001
    v
Apache -> PHP endpoint (MySQLi) -> MySQL (PMIPROJECT.sales)
    ^            |
    |            | JSON response containing transaction records
    +------------+
```

The browser does not connect directly to the database. PHP executes the database query, retrieves the result set as associative arrays, encodes the result as JSON, and returns it to the frontend.

## Repository and deployment structure

The Git working directory was originally located within Apache's DocumentRoot. It has been relocated outside the web directory to separate development resources from deployed application files and reduce the potential exposure of Git metadata and administrative scripts.

```text
C:\wamp64\
|-- private\
|   `-- pmiproject-db.php             # Local credentials; never committed
|-- projects\
|   `-- pmiproject\                   # Git working directory
|       |-- .git\
|       |-- .gitignore
|       |-- README.md
|       |-- index.html
|       |-- styles.css
|       |-- app.js
|       |-- api\
|       |   `-- transactions.php
|       `-- scripts\
|           `-- addEntries.php        # Administrative CLI utility
`-- www\                              # Apache DocumentRoot
    `-- pmiproject\                   # Deployed application
        |-- index.html
        |-- styles.css
        |-- app.js
        `-- api\
            `-- transactions.php
```

Only the files required to serve the application are deployed under `www\pmiproject`. The `.git` directory, README, database credentials, and seeding utility are not deployed to DocumentRoot. Apache's configuration must not expose the private or source directories through an alias or other mapping.

The current deployment process is manual: develop and review changes in the Git working directory, commit the changes, deploy the required application files, and verify the running application. This establishes a foundation for controlled releases and future deployment automation.

## Local setup (development only)

1. Install WampServer with Apache, PHP, MySQL, and the MySQLi/mysqlnd support required by `get_result()`.
2. Clone the repository into `C:\wamp64\projects\pmiproject` or an equivalent non-web-accessible directory.
3. Create the `PMIPROJECT` database and a compatible `sales` table in MySQL.
4. Configure local database accounts with only the permissions required for their respective functions (see Security and limitations).
5. Create the private database configuration file as described below. Do not include credentials in Git or in DocumentRoot.
6. Deploy `index.html`, `styles.css`, `app.js`, and the application endpoint(s) in `api\` to `C:\wamp64\www\pmiproject`. Do not deploy `scripts\` or `.git\`.
7. Populate the database with synthetic records and access the dashboard through Apache at `http://localhost/pmiproject/` rather than opening the HTML file directly.

### Example database schema

The following is a minimal schema compatible with the lookup and seeding functionality. The transaction number must be generated automatically because the seeding utility does not supply it in its `INSERT` statement. Existing installations may require a schema adjustment; back up existing records before modifying the table.

```sql
CREATE DATABASE IF NOT EXISTS PMIPROJECT;
USE PMIPROJECT;

CREATE TABLE sales (
    trans_num INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    trans_date DATETIME NOT NULL,
    trans_amnt DECIMAL(10,2) NOT NULL,
    trans_status VARCHAR(18) NOT NULL,
    store_num CHAR(10) NOT NULL,
    cashier_id CHAR(7) NOT NULL
);
```

### Private database configuration

Create `C:\wamp64\private\pmiproject-db.php` with the following structure. Replace the placeholder locally; never commit an actual password.

```php
<?php
return [
    'host' => 'localhost',
    'username' => 'app_user',
    'password' => 'REPLACE_LOCALLY',
    'database' => 'PMIPROJECT',
    'port' => 3306,
];
```

Both the deployed transaction endpoint and the current seeding utility resolve this configuration using:

```php
$db = require dirname(__DIR__, 3) . '/private/pmiproject-db.php';
```

The directory layout above preserves the required relative path. Adjust it if the project is installed elsewhere. Restrict filesystem access to the private configuration to the accounts that need it.

## Synthetic transaction data generation

The `scripts/addEntries.php` utility was developed to automate population of the `sales` table and establish a sufficiently varied dataset for SQL aggregation and future transaction reporting.

The utility:

- Generates a configurable number of synthetic transactions.
- Generates random transaction timestamps within a specified date range.
- Generates monetary amounts by selecting random integer cent values and converting them to dollars.
- Selects a random transaction status from a predefined array using `array_rand()`.
- Generates synthetic store numbers and cashier IDs.
- Returns generated transaction fields through a reusable PHP function as an associative array.
- Prepares a parameterized `INSERT` statement once and executes it repeatedly with newly generated values.

The script currently uses five statuses: Approved, Declined, Pending, Refunded, and Do Not Honor. Its random distribution and amounts are intended for functional testing, not to represent actual merchant activity or payment behavior.

### Running the seeding utility

Run the utility from the command line rather than through Apache. From PowerShell, with PHP available on the system PATH:

```powershell
Set-Location C:\wamp64\projects\pmiproject
php -l .\scripts\addEntries.php
php .\scripts\addEntries.php
```

The first PHP command checks syntax without executing the script. The second inserts records into the configured database. If PHP is not on PATH, use the full path to the appropriate WampServer `php.exe`.

**Important:** The utility adds new records every time it runs. Review the configured entry count and target database before execution, and use it only with synthetic lab data. The utility needs `INSERT` privileges; a read-only application account cannot perform this operation.

The current implementation shares its database configuration with the lookup endpoint. Until dedicated seeding credentials are implemented, use an authorized write-capable account only during isolated lab seeding, and restore the read-only application configuration before serving the dashboard. Dedicated, separately configured accounts are a planned improvement.

## Transaction lookup API

| Request | Current behavior |
| --- | --- |
| `GET /pmiproject/api/transactions.php?trans_num=1001` | Retrieve matching transaction records |
| `GET /pmiproject/api/transactions.php` | Retrieve records ordered by transaction date |
| `GET /pmiproject/api/transactions.php?trans_num=9999` | Return an empty `transactions` array if there is no match |

Example successful response (synthetic data):

```json
{
  "success": true,
  "transactions": [
    {
      "trans_num": 1001,
      "trans_date": "2026-04-21 13:47:30",
      "trans_amnt": "3.07",
      "trans_status": "Approved",
      "store_num": "1234567890",
      "cashier_id": "1234567"
    }
  ]
}
```

PHP and JSON exceptions handled by the endpoint are logged server-side and return a generic HTTP 500 response. Additional input validation, result limits, and consistent error handling remain planned improvements.

## Security and limitations

This is a **local learning demonstration**

- The dataset is synthetic and contains no real cardholder or merchant information.
- Database credentials are stored outside DocumentRoot and are excluded from the repository.
- Git metadata and the seeding utility are outside DocumentRoot; neither is needed to serve the application.
- Prepared statements separate SQL instructions from user-supplied parameter values.
- The lookup and future reporting APIs should operate with `SELECT` privileges limited to the project database. The seeding utility should use its own account with only the required write permissions. Full separation of those credentials is not yet implemented.
- Authentication, authorization, strict request validation, comprehensive tests, and production hardening have not yet been implemented.
- The application runs on a private lab network; there is no publicly hosted demonstration.

## Development roadmap

| Milestone | Status |
| --- | --- |
| Windows Server / WampServer lab configuration | Complete |
| MySQL schema and transaction lookup API | Complete (core functionality) |
| HTML/CSS/JavaScript frontend integration | Complete (core functionality) |
| Private database configuration | Complete |
| Database backup, restoration, and privilege exercises | Complete |
| Synthetic transaction generation and insertion utility | Complete |
| Separation of source repository and deployed application | Complete |
| SQL date-range filtering and aggregation queries | In progress |
| Transaction reporting API | Planned |
| Reporting dashboard integration | Planned |
| Nginx reverse proxy integration | Planned |
| Input validation, error handling, and bounded queries | Planned |
| Separate application and seeding database credentials | Planned |
| Operational testing, deployment automation, and documentation | Planned |

### 1. Transaction activity and reporting

Extend the application with a reporting feature that accepts a start date and end date. Use MySQL to filter and aggregate data, rather than retrieving every transaction and calculating the report in JavaScript.

- Count transactions and calculate monetary totals grouped by status.
- Include the entire requested end date when filtering the `DATETIME` column.
- Develop and validate aggregation queries using phpMyAdmin, including `COUNT()`, `SUM()`, `GROUP BY`, and `EXPLAIN`.
- Evaluate the potential benefit of an index on `trans_date`.
- Add a separate `api/reports.php` endpoint using validated date parameters, prepared statements, JSON responses, and appropriate HTTP status codes.
- Extend the frontend with date inputs, a status breakdown, transaction counts, and monetary totals. Any approval rate or reported amount must be clearly defined; approved transaction totals do not represent confirmed settlement.

### 2. Nginx reverse proxy

Introduce Nginx on the existing Ubuntu VM as a reverse proxy in front of Apache on the Windows Server VM. Apache will continue to handle PHP execution; MySQL and phpMyAdmin will remain on the Windows Server VM.

Planned architecture:

```text
Browser / Hyper-V host
    |
    v
Ubuntu VM: Nginx reverse proxy
    | HTTP to Windows Server VM
    v
Apache / WampServer -> PHP lookup and reporting APIs -> MySQL
                                                        ^
                                                        |
                                 phpMyAdmin (local administration)
```

The exercise will cover inter-VM connectivity, Nginx server blocks and location directives, `proxy_pass`, request headers, configuration validation, and access/error logs. Only the required application routes will be proxied; phpMyAdmin, MySQL, and private administrative resources will not be exposed through Nginx.

### 3. Reliability, security, and operational support

- Validate input on the server and distinguish malformed requests from valid searches that return no records.
- Bound unfiltered queries and maintain consistent JSON responses.
- Configure separate database accounts and private configuration files for application reads and synthetic data insertion.
- Practice diagnosing failures at the reverse proxy, Apache, PHP, and database layers by simulating controlled service interruptions in the lab.
- Document deployment, verification, and recovery procedures, then explore PowerShell-based deployment automation.

## Development notes

I configured the Windows Server/WampServer lab, created the MySQL database, worked through database permissions and backup/restore exercises, developed the PHP/MySQLi backend with guidance, and troubleshot the frontend-to-API integration. The HTML/CSS/JavaScript frontend was AI-assisted so I could focus on backend development and infrastructure.

The synthetic data generation utility is a continuation of that work, providing a practical exercise in PHP functions, arrays, random value generation, prepared statements, and database inserts. The project is deliberately being developed incrementally, with the objective of understanding each component and how to administer, support, and troubleshoot the complete application stack.
