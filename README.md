# Symfony PayAPI

**Modern RESTful E-commerce Backend** built with Symfony 8, Stripe Payments, Google OAuth, and more.

![PHP](https://img.shields.io/badge/PHP-8.3-blue)
![Symfony](https://img.shields.io/badge/Symfony-8-black)
![Stripe](https://img.shields.io/badge/Stripe-Integrated-brightgreen)

---

## ✨ Features

- **User Authentication**
  - Email/Password login
  - Google OAuth2 integration
  - JWT + Refresh Token system

- **Payments**
  - Stripe Payment Intents
  - Saved cards & payment methods
  - Webhook handling

- **E-commerce Core**
  - Products & Categories
  - Shopping cart with session management
  - Order processing
  - Reviews & Ratings system

- **Advanced Features**
  - reCAPTCHA protection
  - API Query Parameters (`?filter`, `?sort`, `?include`, `?fields`)
  - Sparse fieldsets support
  - Real-time notifications (Mercure ready)

---

## 🛠 Tech Stack

- **Framework**: Symfony 8
- **Payments**: Stripe
- **Auth**: Google OAuth + LexikJWT
- **Database**: Doctrine ORM (MySQL/PostgreSQL)
- **API**: JSON:API compliant
- **Validation**: Symfony Validator
- **Testing**: PHPUnit + Panther
- **WebSockets**: Mercure (optional)

---

## 🚀 Quick Start

### 1. Clone the repository

```bash
git clone https://github.com/yourusername/symfony-payapi.git
cd symfony-payapi
