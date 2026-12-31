# VSM College of Engineering website

This repository contains the deployable static website for VSM College of Engineering, Ramachandrapuram. Pages are prebuilt HTML files, with shared CSS, JavaScript, fonts, and images. There is no Node.js build step in this checkout.

## Preview locally

Use any static HTTP server and serve this directory as the site root. For example, if Python is installed:

```powershell
python -m http.server 8000
```

Then open <http://localhost:8000>. The site uses root-relative URLs such as `/css/style.css`, so serving the directory at the web root matters. Opening `index.html` directly with `file://` may leave styles, scripts, and page links broken.

## Deploy

Upload the contents of this directory to the document root of a static web host or web server. Configure the host to serve `index.html` for `/` and to serve each route directory's `index.html` for its corresponding path (for example, `/about/` -> `about/index.html`). Keep the `css/`, `js/`, and `assets/` directories at the site root.

The repository includes `404.html`, `robots.txt`, and `sitemap-index.xml` with `sitemap-0.xml` for deployment. The sitemap and canonical URLs currently point to `https://www.vsm.edu.in`.

## Project layout

- `index.html` - home page
- `about/`, `admissions/`, `academics/`, `departments/`, `campus/`, `placements/`, `research/`, `iqac/`, `gallery/`, `announcements/`, and `contact/` - page routes; each contains an `index.html`
- `css/style.css` - main site styles
- `css/responsive.css` - responsive layout styles
- `css/animations.css` - animation styles
- `js/navigation.js` - navigation and menu interactions
- `js/other-functions.js` - additional page interactions
- `js/main.js` - theme and page behavior
- `assets/images/` - site, gallery, sports, and recruiter images
- `assets/fonts/` - locally hosted web fonts
- `assets/icons/` - favicon and touch icon

## Editing content

Edit the relevant route's `index.html` to change page content. Shared presentation and behavior live in `css/` and `js/`. Replace or add local media in `assets/` and update references in the HTML.

## External services and content

- The home page loads the Spline viewer from `cdn.spline.design` for its 3D scene.
- Some page links or media may refer to the existing VSM website or other external services. Review those references before changing domains or retiring the old site.
- The contact/enquiry experience may hand off to an external form or the visitor's email client; verify the current page behavior before relying on it for submissions.
- Review college facts, course details, research records, and placement figures in the page HTML before publication.

## License

See [LICENSE.md](LICENSE.md) for the applicable license and attribution information.
