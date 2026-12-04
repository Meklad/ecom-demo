# Ecom Dashboard: Chat With Your Store's Data

This is a small demo project. It shows what happens when you put an AI assistant right inside an admin panel and let it answer questions straight from your database.

It's a simple e-commerce back office built with **Laravel** and **Filament**. You get customers, products, orders, order items and invoices, all filled with realistic sample data. In the bottom corner there's a chat button. Behind it sits an **n8n** workflow that turns a question like *"Which customers have overdue invoices this month?"* into SQL, runs it against the store's MySQL database and answers in plain language.

The goal isn't to build a full shop. It's to show how little glue it takes to give admins a "just ask" experience on top of data they already have.

## What's inside

- **An admin panel at `/dashboard`.** It has resources for customers, products, orders and invoices.
- **Order items that keep totals honest.** When you add, edit or remove an item, the order total is recalculated on the spot, without a page refresh. If the order's invoice isn't paid yet, its amount follows the new total too.
- **Finished records are locked.** Once an order is **shipped** or **cancelled**, or an invoice is **paid**, it becomes read-only: no editing, no deleting, no changing its items.
- **Invoice breakdowns with VAT.** Each invoice lists the items of its order and ends with a subtotal, 14% VAT and total. Prices are treated as VAT-inclusive.
- **Believable seed data.** There are 30 customers, 40 real-world electronics products and 150 orders spread over the last six months. Only about 30% of orders and invoices are paid or shipped, so there's plenty of pending, cancelled, unpaid and overdue data to ask questions about.
- **The AI chat.** Messages go through a small Laravel proxy, so the n8n webhook URL and API key never reach the browser. Each chat is also tied to the logged-in admin.

## What you'll need

- PHP 8.3 or newer, with the `bcmath`, `pdo_mysql` and `pdo_sqlite` extensions
- Composer
- Node.js and npm
- MySQL (or MariaDB)
- An n8n instance, either self-hosted or n8n Cloud. You only need this for the chat; the panel works fine without it.

## Getting it running

### 1. Clone and install

```bash
git clone https://github.com/Meklad/ecom-demo.git ecom-dashboard
cd ecom-dashboard

composer install
npm install

cp .env.example .env
php artisan key:generate
```

### 2. Point it at MySQL

The app uses MySQL for its real data. Create an empty database first:

```sql
CREATE DATABASE ecom_dashboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then open `.env` and swap the default SQLite settings for your MySQL details:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecom_dashboard
DB_USERNAME=root
DB_PASSWORD=your-password
```

Now build the tables and load the sample data:

```bash
php artisan migrate --seed
```

If you ever want to start over with a fresh copy of the demo data, run:

```bash
php artisan migrate:fresh --seed
```

The seed data is generated with a fixed seed, so you get the same dataset every time.

### 3. Start the app

```bash
composer dev
```

That one command starts everything you need side by side: the Laravel server, the queue worker, the log viewer and Vite for the frontend assets. Then open:

**http://localhost:8000/dashboard**

and log in with the demo admin account:

| Email | Password |
|---|---|
| `admin@demo-dashboard.test` | `password` |

## Setting up the AI chat with n8n

The workflow lives in the `n8n-workflow/` folder. Here's how to get it talking to the app.

### 1. Import the workflow

In n8n, create a new workflow, open the **⋯** menu, choose **Import from File…** and pick:

```
n8n-workflow/Chat with Ecom Database.json
```

You'll see a short chain of nodes:

1. **Receive Admin Message:** a webhook that the Laravel app posts chat messages to.
2. **AI Agent:** knows the store's schema and writes the SQL.
3. **Groq Chat Model:** the LLM behind the agent (`openai/gpt-oss-120b` on Groq).
4. **Simple Memory:** remembers the last few messages of each conversation.
5. **Execute a SQL query in MySQL:** the tool the agent uses to read the database.
6. **Respond to Webhook:** sends the answer back to the app.

### 2. Add the credentials

Imported workflows don't carry credentials with them, so you'll need to create three and attach them to the right nodes.

- **Header Auth**, on the *Receive Admin Message* node. Set the header **Name** to `x-api-key` and the **Value** to a long random string. Keep that string handy, because the app needs the same value.
- **MySQL**, on the *Execute a SQL query in MySQL* node. Use the same database as the app. It's a good idea to create a dedicated **read-only** MySQL user for this. The agent is told to only run `SELECT` queries, but it's nicer not to have to rely on that:

  ```sql
  CREATE USER 'n8n_reader'@'%' IDENTIFIED BY 'another-strong-password';
  GRANT SELECT ON ecom_dashboard.* TO 'n8n_reader'@'%';
  ```

  If n8n runs in Docker, remember that `127.0.0.1` means the container itself. Use `host.docker.internal` or your machine's IP as the host instead.

- **Groq**, on the *Groq Chat Model* node. Paste an API key from [console.groq.com](https://console.groq.com). If you prefer a different provider, you can swap this node for any other chat model node.

### 3. Activate it and connect the app

Save the workflow and switch it to **Active**. Then open the webhook node and copy its **Production URL**. It looks something like `https://your-n8n-host/webhook/89514a46-…`.

Back in the app's `.env`, fill in:

```dotenv
N8N_CHAT_ENABLED=true
N8N_CHAT_WEBHOOK_URL=https://your-n8n-host/webhook/89514a46-...
N8N_CHAT_API_KEY=the-same-random-string-from-the-header-auth-credential
```

Clear the config cache so the new values are picked up:

```bash
php artisan config:clear
```

Refresh the dashboard, click the chat button and try something like:

- *"How many orders are still pending?"*
- *"Who are our top 5 customers by total spend?"*
- *"List the overdue invoices with the customer's name."*

If the chat replies with a friendly fallback message instead of an answer, check `storage/logs/laravel.log`. The proxy logs a warning when n8n can't be reached or sends back something unexpected.

## Running the tests

The tests don't touch your MySQL data. `phpunit.xml` already switches the test run to an **in-memory SQLite** database, so all you need is the `pdo_sqlite` extension:

```bash
php artisan test
```

To run just one file or test:

```bash
php artisan test tests/Feature/FinalStatusLockTest.php
php artisan test --filter=test_paid_invoice_cannot_be_edited_or_deleted
```

## Built with

- [Laravel](https://laravel.com) 13
- [Filament](https://filamentphp.com) 5
- [n8n](https://n8n.io) with LangChain agent nodes
- [alkoumi/filament-n8n-chat](https://github.com/alkoumi/filament-n8n-chat) for the chat widget
- [Pest](https://pestphp.com) for testing
