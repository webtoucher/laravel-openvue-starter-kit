<p align="center">
  <a href="README.md">🇬🇧 English</a> |
  <a href="README.ru.md">🇷🇺 Русский</a> |
  <strong>🇨🇳 中文</strong>
</p>

# Laravel + OpenVue 入门套件

## 简介

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Inertia](https://img.shields.io/badge/Inertia-v3-3068F6?logo=inertia&logoColor=white)](https://inertiajs.com)
[![Vue](https://img.shields.io/badge/Vue-3-42B883?logo=vue.js&logoColor=white)](https://vuejs.org)

一个基于 [Laravel](https://laravel.com/docs/master)、[Inertia.js](https://inertiajs.com/)、[OpenVue](https://openvue.dev/) 组件和 [Tailwind CSS](https://tailwindcss.com/) 的基础认证入门套件。

## 文档

完整文档位于 <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/>，提供英语、俄语和中文版本。

## 环境要求

- [DDEV](https://ddev.com/)（需要 Docker 或 Podman）

项目在 DDEV 中运行 PHP 8.6 和 PostgreSQL 18。

## 快速开始

```bash
ddev start
ddev composer install
cp .env.example .env
ddev artisan key:generate
ddev artisan migrate
ddev npm install
ddev npm run dev
```

应用可通过 <https://laravel-openvue-starter-kit.ddev.site> 访问。
Mailpit 可通过 <https://laravel-openvue-starter-kit.ddev.site:8026> 访问。

## 常用命令

```bash
ddev composer test          # 运行测试套件
ddev composer analyse       # 运行 PHPStan
ddev exec vendor/bin/pint   # 格式化 PHP 代码
ddev npm run build          # 构建前端资源
ddev npm run typecheck      # TypeScript 类型检查
ddev npm run lint           # ESLint
```
