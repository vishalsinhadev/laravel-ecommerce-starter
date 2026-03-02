# Laravel E-Commerce Starter

## 🛒 Overview

A stunningly fast, robust, and scalable e-commerce REST API starter pack built on the **Lumen (Laravel)** micro-framework. It is designed from the ground up to integrate seamlessly with modern frontend frameworks (Vue, React, Next.js) or mobile applications, providing a solid foundation for your next e-commerce platform.

## ✨ Key Features

- **Lighting Fast Performance**: Built on the Lumen micro-framework, optimized for high-performance API delivery.
- **Secure Authentication**: Robust OAuth2 API authentication out-of-the-box via **Laravel Passport**.
- **Payment Gateway Integrations**: Ready-to-use support for **Stripe** and **GlobalPayments** SDKs.
- **Cloud Storage**: Seamless media and asset management using **AWS S3** (`league/flysystem-aws-s3-v3`).
- **Serverless Ready**: Pre-configured to support serverless deployments via AWS and **Bref**.
- **Marketing & Newsletters**: Integrated with `spatie/laravel-newsletter` for seamless subscriber management.
- **Developer Tools**: Equipped with Inspector APM, Laravel Log Viewer, and Swagger UI for an excellent Developer Experience (DX).

## 📋 Prerequisites

Before you begin, ensure you have the following installed:

- **PHP** >= 7.3 or 8.0
- **Composer**
- **Node.js** & **npm** (for Serverless deployments and tooling)
- **MySQL** / **PostgreSQL**
- **Redis** (Optional, recommended for caching and queued jobs)

## 🚀 Installation & Setup

Follow these steps to get your development environment running:

1. **Clone the repository:**
   ```bash
   git clone <your-repository-url>
   cd laravel-ecommerce-starter
   ```

2. **Install PHP Dependencies:**
   ```bash
   composer install
   ```

3. **Install NPM Dependencies (Optional for Serverless/Dev tools):**
   ```bash
   npm install
   ```

4. **Environment Configuration:**
   Copy the example environment file and configure your local settings, database credentials, AWS, and Payment Gateway keys.
   ```bash
   cp .env.example .env
   ```

5. **Run Database Migrations:**
   Ensure your database is created and configured in `.env`, then run:
   ```bash
   php artisan migrate
   ```

6. **Install Passport (OAuth2 Setup):**
   Generate the encryption keys needed for secure API tokens.
   ```bash
   php artisan passport:install
   ```

7. **Start the Local Development Server:**
   ```bash
   php -S localhost:8000 -t public
   ```
   *Your API will now be accessible at `http://localhost:8000`.*

## ☁️ Deployment (Serverless)

This starter project supports robust Serverless deployments using the Serverless framework and AWS. Ensure your AWS credentials are appropriately configured in your environment.

To deploy your application to AWS Lambda:
```bash
npm run build # (if applicable)
serverless deploy
```

## 🤝 Contributing

Contributions, issues, and feature requests are welcome! 
If you have suggestions for improvements or want to add a feature, feel free to fork the repository, make your changes, and create a Pull Request.

## 📄 License

This starter template is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
