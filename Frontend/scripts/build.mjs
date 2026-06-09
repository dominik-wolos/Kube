import { mkdir, readFile, readdir, rm, writeFile, copyFile } from "node:fs/promises";
import { dirname, extname, join, relative } from "node:path";
import { fileURLToPath } from "node:url";
import { stripTypeScriptTypes } from "node:module";

const projectRoot = join(dirname(fileURLToPath(import.meta.url)), "..");
const srcDir = join(projectRoot, "src");
const publicDir = join(projectRoot, "public");
const distDir = join(projectRoot, "dist");
const assetsDir = join(distDir, "assets");

await rm(distDir, { force: true, recursive: true });
await mkdir(assetsDir, { recursive: true });

await copyPublic();
await compileTypeScript();
await copyFile(join(srcDir, "styles.css"), join(assetsDir, "styles.css"));
await writeIndex();

console.log("Built frontend into dist/");

async function copyPublic() {
  await copyDirectory(publicDir, distDir);
}

async function compileTypeScript() {
  const files = await listFiles(srcDir);

  await Promise.all(
    files
      .filter((file) => extname(file) === ".ts")
      .map(async (file) => {
        const source = await readFile(file, "utf8");
        const relativePath = relative(srcDir, file).replace(/\.ts$/, ".js");
        const target = join(assetsDir, relativePath);
        const javascript = stripTypeScriptTypes(source, { mode: "strip" }).replaceAll(".ts\"", ".js\"");

        await mkdir(dirname(target), { recursive: true });
        await writeFile(target, javascript);
      })
  );
}

async function writeIndex() {
  const source = await readFile(join(projectRoot, "index.html"), "utf8");
  const html = source
    .replace("/src/styles.css", "/assets/styles.css")
    .replace("/src/main.ts", "/assets/main.js");

  await writeFile(join(distDir, "index.html"), html);
}

async function copyDirectory(from, to) {
  await mkdir(to, { recursive: true });

  for (const entry of await readdir(from, { withFileTypes: true })) {
    const source = join(from, entry.name);
    const target = join(to, entry.name);

    if (entry.isDirectory()) {
      await copyDirectory(source, target);
    } else {
      await copyFile(source, target);
    }
  }
}

async function listFiles(directory) {
  const entries = await readdir(directory, { withFileTypes: true });
  const files = await Promise.all(
    entries.map((entry) => {
      const fullPath = join(directory, entry.name);
      return entry.isDirectory() ? listFiles(fullPath) : fullPath;
    })
  );

  return files.flat();
}

