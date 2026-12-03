<div align="center">

# 🔗 Generador de Enlaces PHP

**Indexador concurrente de URLs y Query Strings moderno en PHP 8.6**
*Concurrent URL & Query-String Link Indexer built for PHP 8.6*

[![PHP 8.6+](https://img.shields.io/badge/PHP-8.6%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![SQLite](https://img.shields.io/badge/SQLite-PDO-003B57?style=for-the-badge&logo=sqlite&logoColor=white)](https://www.sqlite.org/)
[![Zero Dependencies](https://img.shields.io/badge/Dependencies-Zero-22c55e?style=for-the-badge)](#)
[![Web + CLI](https://img.shields.io/badge/Interface-Web%20%2B%20CLI-ef4444?style=for-the-badge)](#)

[🇪🇸 Español](#-español) · [🇬🇧 English](#-english) · [🇫🇷 Français](#-français) · [🇯🇵 日本語](#-日本語) · [🇨🇳 中文](#-中文)

</div>

---

<div align="center">

### 📸 Capturas / Screenshots

![Generador de Enlaces PHP 8.6 - Interfaz principal](docs/screenshot.png)

*Interfaz principal con streaming SSE en vivo, métricas de latencia y resultados de Hacker News (`?id={id}`).*

![Galería de 20 sitios de ejemplo](docs/presets.png)

*Galería integrada con 20 sitios públicos verificados (foros, portales de descargas, pastebins, query strings y APIs).*

</div>

---

## 🇪🇸 Español

**Generador de Enlaces PHP v2.0** es una reescritura completa a **PHP 8.6** del indexador automático de URLs con parámetros numéricos (como `?p=123`, `?id=1`, `?curid=100` o rutas con relleno de ceros como `A000045`).

### ✨ Novedades y características (v2.0 — PHP 8.6)

- **PHP 8.6 nativo y tipado estricto (`strict_types=1`)**:
  - `clamp()` para validación segura de rangos, concurrencia y timeouts.
  - `Time\Duration` para medición de latencia y duración total con precisión de nanosegundos.
  - `SortDirection` (`Ascending` / `Descending`) para ordenación nativa de resultados.
  - **Partial Function Application (`?`)** y **Pipe Operator (`|>`)** en el pipeline de limpieza de texto.
  - Propiedades `readonly` con valores por defecto y `Backed Enums` (`ExtractionMode`, `ExportFormat`).
  - `Uri\Rfc3986\Uri` para validación estricta RFC 3986 y protección anti-SSRF (bloqueo de hosts locales/IPs privadas).
  - `Dom\HTMLDocument` para extracción HTML5 con selectores CSS reales (`querySelector`).
- **Escaneo concurrente + Streaming en tiempo real (SSE)**: peticiones paralelas con `curl_multi` (1–15 hilos), barra de progreso en vivo y botón de detención inmediata.
- **4 motores de extracción**: `Auto`, `CSS` (selectores como `.titleline > a`, `h1`, `#ctitle`), `Regex` (PCRE) y `JSON` (notación con puntos como `title`, `name`, `data.title`).
- **Plantillas flexibles**: compatible con prefijo clásico (`https://es.wikipedia.org/?curid=`), marcador `{id}` y relleno con ceros `{id:06}`, además de paso configurable (`step`).
- **Persistencia real en SQLite**: completa la función pendiente desde 2016 guardando escaneos y enlaces en `data/enlaces.sqlite` con pestaña de historial para reabrir, exportar o eliminar registros.
- **Exportación multiformato**: descarga resultados en **HTML** (página autónoma), **JSON**, **CSV** (compatible con Excel) y **Markdown**, o copia todas las URLs al portapapeles.
- **Interfaz moderna y multilingüe**: tema oscuro/claro, búsqueda instantánea, filtros por estado HTTP (`2xx` / errores) e idioma seleccionable en vivo (`ES / EN / FR / 日本語 / 中文`).
- **Modo CLI incluido**: ejecutable desde terminal mediante `bin/generador`.

### 📋 Requisitos

- **PHP 8.6+** con extensiones estándar: `curl`, `dom`, `json`, `mbstring`, `pdo_sqlite`.
- Sin dependencias externas de Composer (funciona directamente nada más clonar).

### 🚀 Instalación y uso (Web)

```bash
git clone https://github.com/christiancabrero/Generador-Enlaces-PHP.git
cd Generador-Enlaces-PHP
php -S 127.0.0.1:8080
```

Abre **[http://127.0.0.1:8080](http://127.0.0.1:8080)** en tu navegador:
1. Selecciona uno de los **20 sitios de ejemplo** (foros, descargas, pastebins, query strings o APIs) o introduce tu propia plantilla URL (p. ej. `https://foro.elhacker.net/index.php?topic={id}`).
2. Ajusta el rango (`Inicio`, `Fin`, `Paso`, `Ceros`) y el motor de extracción (`Auto`, `CSS`, `Regex`, `JSON`).
3. Opcionalmente activa **Solo HTTP 2xx** o **Guardar en SQLite**.
4. Pulsa **Generar enlaces** y observa los resultados en tiempo real. Exporta a HTML, JSON, CSV o Markdown con un clic.

### 💻 Uso por consola (CLI)

```bash
# Listar los 20 sitios de ejemplo
php bin/generador --list-presets

# Ejecutar un preset y guardar en SQLite
php bin/generador --preset=hackernews --start=1 --end=10 --sqlite

# Escanear una plantilla personalizada y exportar a Markdown
php bin/generador --url="https://es.wikipedia.org/?curid={id}" --start=100 --end=108 --mode=css --pattern="h1" --format=markdown --output=wiki.md
```

---

## 🇬🇧 English

**PHP Link Generator v2.0** is a full **PHP 8.6** modernization of the numeric URL & query-string indexer (e.g., `?p=123`, `?id=1`, `?curid=100`, or zero-padded paths such as `A000045`).

### ✨ What’s New in v2.0 (PHP 8.6)

- **Native PHP 8.6 (`declare(strict_types=1)`)**:
  - `clamp()` for safe bounds on ranges, concurrency, step, and timeouts.
  - `Time\Duration` for nanosecond-precision per-link latency and total scan timing.
  - Native `SortDirection` enum (`Ascending` / `Descending`) for result sorting.
  - **Partial Function Application (`?`)** and **Pipe Operator (`|>`)** in the HTML/text normalization pipeline.
  - `readonly` property defaults and backed enums (`ExtractionMode`, `ExportFormat`).
  - `Uri\Rfc3986\Uri` validation with SSRF protection (blocks localhost and private/reserved IP ranges).
  - `Dom\HTMLDocument` HTML5 parser with native CSS `querySelector()`.
- **Concurrent Crawling + Real-Time SSE Streaming**: parallel `curl_multi` requests (1–15 workers) streaming live rows, KPI counters, progress bar, and instant cancellation.
- **4 Extraction Engines**: `Auto`, `CSS` selectors, `Regex` (PCRE), and `JSON` dot-path extraction for REST APIs.
- **Flexible URL Templates**: supports classic prefix mode (`https://en.wikipedia.org/?curid=`), `{id}` placeholder, zero-padding `{id:06}`, and custom step increments.
- **SQLite Persistence**: fulfills the original SQLite/database TODO via PDO SQLite (`data/enlaces.sqlite`) with a built-in History tab.
- **Multi-Format Export**: download as standalone **HTML**, **JSON**, **CSV**, or **Markdown**, or copy URLs in one click.
- **Modern Multilingual UI**: dark/light theme toggle, instant search & HTTP status filters, and live language switcher (`ES / EN / FR / JP / CN`).
- **Built-in CLI**: run directly from your terminal via `bin/generador`.

### 📋 Requirements

- **PHP 8.6+** with standard extensions: `curl`, `dom`, `json`, `mbstring`, `pdo_sqlite`.
- Zero external dependencies required.

### 🚀 Installation & Quick Start

```bash
git clone https://github.com/christiancabrero/Generador-Enlaces-PHP.git
cd Generador-Enlaces-PHP
php -S 127.0.0.1:8080
```

Visit **[http://127.0.0.1:8080](http://127.0.0.1:8080)**, pick any of the **20 built-in example sites** (forums, download portals, pastebins, query strings & APIs) or type your URL template, configure your range and extraction mode, and click **Generate Links**.

### 💻 CLI Usage

```bash
php bin/generador --list-presets
php bin/generador --preset=pokeapi --start=1 --end=10 --format=json
php bin/generador --url="https://www.rfc-editor.org/info/rfc{id}" --start=9110 --end=9116 --sqlite --format=csv --output=rfcs.csv
```

---

## 🇫🇷 Français

**Générateur de Liens PHP v2.0** est une refonte complète pour **PHP 8.6** de l’indexeur automatique d’URLs numériques et de paramètres query string (`?p=123`, `?id=1`, `?curid=100`, `A{id:06}`).

### ✨ Fonctionnalités principales (v2.0 — PHP 8.6)

- **PHP 8.6 natif (`strict_types=1`)** : utilisation de `clamp()`, `Time\Duration`, l’énumération native `SortDirection`, l’application partielle de fonctions (`?`), l’opérateur pipe (`|>`), les propriétés `readonly` avec valeurs par défaut, `Uri\Rfc3986\Uri` (protection anti-SSRF) et `Dom\HTMLDocument`.
- **Exploration concurrente et streaming SSE en direct** : requêtes parallèles via `curl_multi` (1 à 15 connexions), barre de progression en temps réel et bouton d’arrêt.
- **4 moteurs d’extraction** : `Auto`, sélecteur `CSS`, expression régulière `Regex` (PCRE) et champ `JSON`.
- **Historique SQLite natif** : enregistrement automatique dans `data/enlaces.sqlite` via PDO SQLite pour rouvrir, exporter ou supprimer d’anciens scans.
- **Export multiformat** : exportation en **HTML**, **JSON**, **CSV** et **Markdown**.
- **Interface moderne et multilingue** : thème sombre/clair, recherche instantanée, filtres HTTP `2xx`/erreurs et sélecteur de langue (`ES / EN / FR / 日本語 / 中文`).
- **Outil CLI inclus** : `php bin/generador`.

### 🚀 Installation et démarrage rapide

```bash
git clone https://github.com/christiancabrero/Generador-Enlaces-PHP.git
cd Generador-Enlaces-PHP
php -S 127.0.0.1:8080
```

Ouvrez **[http://127.0.0.1:8080](http://127.0.0.1:8080)** dans votre navigateur, sélectionnez l’un des **20 sites d’exemple** (forums, portails de téléchargement, pastebins, query strings et APIs) ou saisissez votre modèle URL, puis cliquez sur **Générer les liens**.

```bash
# Exemple en ligne de commande
php bin/generador --preset=xkcd --start=1 --end=10 --format=markdown
```

---

## 🇯🇵 日本語

**Generador de Enlaces PHP v2.0** は、数値パラメータ付き URL（`?p=123`、`?id=1`、`?curid=100`、ゼロ埋め `A{id:06}` など）を並列に探索・タイトル抽出・エクスポートする **PHP 8.6** 対応リンクインデクサーです。

### ✨ 主な機能（v2.0 — PHP 8.6）

- **PHP 8.6 の最新機能を活用**：`clamp()`、`Time\Duration`、`SortDirection` Enum、部分関数適用（`?`）、パイプ演算子（`|>`）、`readonly` プロパティのデフォルト値、`Uri\Rfc3986\Uri`（SSRF 対策付き）、`Dom\HTMLDocument` を採用。
- **並列取得＋リアルタイム SSE ストリーミング**：`curl_multi` による並列リクエスト（1〜15）で、進捗バーと結果をリアルタイム表示。いつでも停止可能。
- **4 種類の抽出エンジン**：`Auto` / `CSS` セレクタ / `Regex`（正規表現）/ `JSON` ドットパス抽出。
- **SQLite 履歴保存**：`data/enlaces.sqlite`（PDO SQLite）にスキャン履歴を永続化し、再表示・再エクスポート・削除が可能。
- **マルチフォーマット出力**：**HTML**・**JSON**・**CSV**・**Markdown** 形式でワンクリックダウンロード。
- **モダン UI & 5 言語対応**：ダーク/ライトテーマ切替、検索・HTTP ステータス絞り込み、リアルタイム言語切替（`ES / EN / FR / 日本語 / 中文`）。
- **CLI ツール同梱**：`php bin/generador` から直接実行可能。

### 🚀 インストールと起動

```bash
git clone https://github.com/christiancabrero/Generador-Enlaces-PHP.git
cd Generador-Enlaces-PHP
php -S 127.0.0.1:8080
```

ブラウザで **[http://127.0.0.1:8080](http://127.0.0.1:8080)** を開き、内蔵の **20 個のサンプルサイト**（フォーラム・ダウンロードサイト・Pastebin・クエリ文字列・API）を選ぶか URL テンプレートを入力して「リンクを生成」をクリックします。

```bash
# CLI 実行例
php bin/generador --preset=oeis --start=40 --end=46 --format=table
```

---

## 🇨🇳 中文

**Generador de Enlaces PHP v2.0** 是基于 **PHP 8.6** 全面重构的并发 URL 与数字查询参数（如 `?p=123`、`?id=1`、`?curid=100` 或补零路径 `A{id:06}`）链接索引与标题提取工具。

### ✨ 核心特性（v2.0 — PHP 8.6）

- **全面采用 PHP 8.6 原生特性**：`clamp()` 安全边界约束、`Time\Duration` 纳秒级耗时统计、原生 `SortDirection` 枚举、偏函数应用（`?`）、管道操作符（`|>`）、`readonly` 属性默认值、`Uri\Rfc3986\Uri` 严格校验（内置 SSRF 防护）以及 `Dom\HTMLDocument` HTML5 解析器。
- **高并发抓取 + SSE 实时流式推送**：通过 `curl_multi` 并发请求（1–15 并发），实时展示进度条、统计指标与结果列表，支持随时中断。
- **4 种提取引擎**：`Auto`（自动识别）、`CSS` 选择器、`Regex`（PCRE 正则）与 `JSON` 点路径字段提取。
- **SQLite 历史持久化**：使用 PDO SQLite（`data/enlaces.sqlite`）自动保存扫描记录与链接，支持在历史标签页中随时重新打开、导出或清理。
- **多格式导出**：一键导出为独立 **HTML**、**JSON**、**CSV**（兼容 Excel）与 **Markdown** 文件。
- **现代化多语言界面**：支持暗色/亮色主题切换、即时搜索、HTTP 状态过滤及 5 种界面语言实时切换（`ES / EN / FR / 日本語 / 中文`）。
- **内置命令行工具（CLI）**：可通过 `php bin/generador` 直接在终端运行。

### 🚀 安装与快速启动

```bash
git clone https://github.com/christiancabrero/Generador-Enlaces-PHP.git
cd Generador-Enlaces-PHP
php -S 127.0.0.1:8080
```

在浏览器打开 **[http://127.0.0.1:8080](http://127.0.0.1:8080)**，选择内置的 **20 个示例网站**（论坛、下载站、Pastebin、查询参数与 API）或输入自定义 URL 模板，点击 **生成链接** 即可开始实时抓取。

```bash
# 命令行示例
php bin/generador --preset=rickandmorty --start=1 --end=10 --format=markdown --output=characters.md
```

---

## 🌐 Built-in Example Sites / Sitios de Ejemplo (20)

| # | Site | Category | URL Template | Mode / Pattern | Default Range |
|---:|---|---|---|---|---|
| 1 | **ElHacker.net** | Forum (`?topic=`) | `https://foro.elhacker.net/index.php?topic={id}` | `CSS`: `title` | `500000..500007` |
| 2 | **Debian User Forums** | Forum (`?t=`) | `https://forums.debian.net/viewtopic.php?t={id}` | `CSS`: `title` | `155000..155007` |
| 3 | **Arch Linux BBS** | Forum (`?id=`) | `https://bbs.archlinux.org/viewtopic.php?id={id}` | `CSS`: `title` | `295000..295007` |
| 4 | **Hacker News** | Forum (`?id=`) | `https://news.ycombinator.com/item?id={id}` | `CSS`: `.titleline > a` | `1..8` |
| 5 | **Vim.org Scripts** | Downloads (`?script_id=`) | `https://www.vim.org/scripts/script.php?script_id={id}` | `CSS`: `title` | `1..8` |
| 6 | **ModDB Downloads** | Downloads | `https://www.moddb.com/downloads/{id}` | `CSS`: `title` | `100..107` |
| 7 | **GNOME Extensions** | Downloads | `https://extensions.gnome.org/extension/{id}/` | `CSS`: `title` | `19..26` |
| 8 | **LibreOffice Extensions** | Downloads | `https://extensions.libreoffice.org/en/extensions/show/{id}` | `CSS`: `title` | `100..107` |
| 9 | **Freesound Audio** | Downloads | `https://freesound.org/s/{id}/` | `CSS`: `title` | `100..107` |
| 10 | **GitHub Gists** | Pastebin / JSON | `https://api.github.com/gists/{id}` | `JSON`: `description` | `1..10` |
| 11 | **Pastebin.pl** | Pastebin | `https://pastebin.pl/view/{id}` | `CSS`: `title` | `1..6` |
| 12 | **Debian Pastezone** | Pastebin | `https://paste.debian.net/{id}/` | `CSS`: `title` | `1335000..1335007` |
| 13 | **Paste.ee** | Pastebin | `https://paste.ee/p/{id}` | `CSS`: `title` | `1..6` |
| 14 | **Wikipedia (ES)** | Query String | `https://es.wikipedia.org/?curid={id}` | `CSS`: `h1` | `100..108` |
| 15 | **PHP Bug Tracker** | Query String | `https://bugs.php.net/bug.php?id={id}` | `CSS`: `title` | `80000..80007` |
| 16 | **IETF RFC Editor** | Reference | `https://www.rfc-editor.org/info/rfc{id}` | `CSS`: `title` | `9110..9116` |
| 17 | **OEIS Sequences** | Zero-Pad | `https://oeis.org/A{id:06}` | `CSS`: `title` | `40..46` |
| 18 | **xkcd Comics** | Web / HTML | `https://xkcd.com/{id}/` | `CSS`: `#ctitle` | `1..10` |
| 19 | **PokéAPI** | REST API | `https://pokeapi.co/api/v2/pokemon/{id}` | `JSON`: `name` | `1..10` |
| 20 | **JSONPlaceholder** | REST API | `https://jsonplaceholder.typicode.com/posts/{id}` | `JSON`: `title` | `1..10` |

---

## 📁 Project Structure / Estructura

```text
Generador-Enlaces-PHP/
├── index.php                  # Multilingual responsive Web UI (ES/EN/FR/JP/CN)
├── api.php                    # REST + Server-Sent Events (SSE) backend endpoint
├── bin/
│   └── generador              # PHP 8.6 CLI tool
├── src/
│   ├── bootstrap.php          # PHP 8.6 runtime guard & PSR-4 autoloader
│   ├── Config/
│   │   ├── ExampleSites.php   # 20 verified example site presets (forums, downloads, pastebins, APIs)
│   │   ├── ExportFormat.php   # Backed enum (HTML, JSON, CSV, Markdown)
│   │   └── ExtractionMode.php # Backed enum (Auto, CSS, Regex, JSON)
│   ├── Model/
│   │   ├── LinkResult.php     # Readonly result DTO + Time\Duration
│   │   ├── ScanConfig.php     # Validated scan config (clamp, SortDirection)
│   │   └── ScanSummary.php    # Aggregated scan metrics
│   ├── Service/
│   │   ├── ContentExtractor.php # Dom\HTMLDocument, Regex, JSON, PFA (?), Pipe (|>)
│   │   ├── Exporter.php       # XSS-safe HTML, JSON, CSV, Markdown renderers
│   │   ├── LinkScanner.php    # Concurrent curl_multi crawler + streaming callback
│   │   └── UrlTemplate.php    # Uri\Rfc3986\Uri parser + SSRF protection
│   └── Storage/
│       └── SqliteRepository.php # PDO SQLite persistence layer
├── assets/
│   ├── css/app.css            # Modern dark/light theme stylesheet
│   └── js/
│       ├── i18n.js            # ES / EN / FR / JP / CN UI translations
│       └── app.js             # SSE streaming client, filters, gallery & history
├── docs/
│   ├── screenshot.png         # Main UI screenshot
│   └── presets.png            # Example sites gallery screenshot
└── composer.json              # PHP ^8.6 metadata & PSR-4 autoload
```

---

<div align="center">
Made with ❤️ and PHP 8.6 by <a href="https://github.com/christiancabrero">Christian Cabrero</a>
</div>
