import { createServer } from "node:http";
import { readFile, stat } from "node:fs/promises";
import { dirname, extname, join, normalize } from "node:path";
import { fileURLToPath } from "node:url";
import { stripTypeScriptTypes } from "node:module";

const projectRoot = join(dirname(fileURLToPath(import.meta.url)), "..");
const port = Number(process.env.FRONTEND_PORT ?? 5173);
const host = process.env.FRONTEND_HOST ?? "127.0.0.1";

createServer(async (request, response) => {
  try {
    const requestUrl = new URL(safeRequestUrl(request.url), `http://${request.headers.host ?? "localhost"}`);
    const pathname = decodeURIComponent(requestUrl.pathname);

    if (pathname === "/healthz") {
      send(response, 200, "ok\n", "text/plain; charset=utf-8");
      return;
    }

    const file = resolveRequestPath(pathname);
    const content = await readFile(file);

    if (extname(file) === ".ts") {
      const javascript = stripTypeScriptTypes(content.toString("utf8"), { mode: "strip" });
      send(response, 200, javascript, "application/javascript; charset=utf-8");
      return;
    }

    send(response, 200, content, contentType(file));
  } catch (error) {
    if (isNotFound(error)) {
      const html = await readFile(join(projectRoot, "index.html"));
      send(response, 200, html, "text/html; charset=utf-8");
      return;
    }

    console.error(error);
    send(response, 500, "Internal server error\n", "text/plain; charset=utf-8");
  }
}).listen(port, host, () => {
  console.log(`Frontend available at http://${host}:${port}`);
});

function resolveRequestPath(pathname) {
  const cleanPath = normalize(pathname).replace(/^(\.\.[/\\])+/, "");

  if (cleanPath === "/" || cleanPath === ".") {
    return join(projectRoot, "index.html");
  }

  if (cleanPath === "/config.js") {
    return join(projectRoot, "public", "config.js");
  }

  if (cleanPath.startsWith("/src/")) {
    return join(projectRoot, cleanPath);
  }

  if (cleanPath.startsWith("/public/")) {
    return join(projectRoot, cleanPath);
  }

  return join(projectRoot, "public", cleanPath);
}

function safeRequestUrl(value) {
  if (!value || value.startsWith("//")) {
    return "/";
  }

  return value;
}

function send(response, statusCode, body, type) {
  response.writeHead(statusCode, {
    "Content-Type": type,
    "Cache-Control": "no-store"
  });
  response.end(body);
}

function contentType(file) {
  switch (extname(file)) {
    case ".html":
      return "text/html; charset=utf-8";
    case ".css":
      return "text/css; charset=utf-8";
    case ".js":
      return "application/javascript; charset=utf-8";
    case ".json":
      return "application/json; charset=utf-8";
    case ".svg":
      return "image/svg+xml";
    default:
      return "application/octet-stream";
  }
}

function isNotFound(error) {
  return error && typeof error === "object" && "code" in error && error.code === "ENOENT";
}
