import path from "node:path";

const buildRemotePatterns = () => {
  const patterns = [
    {
      protocol: "https",
      hostname: "api.drymunch.com",
      pathname: "/**",
    },
    {
      protocol: "https",
      hostname: "dashboard.drymunch.com",
      pathname: "/**",
    },
    {
      protocol: "https",
      hostname: "drymunch.com",
      pathname: "/**",
    },
    {
      protocol: "https",
      hostname: "www.drymunch.com",
      pathname: "/**",
    },
    {
      protocol: "http",
      hostname: "127.0.0.1",
      port: "8000",
      pathname: "/**",
    },
    {
      protocol: "http",
      hostname: "localhost",
      port: "8000",
      pathname: "/**",
    },
  ];

  const apiUrl = process.env.NEXT_PUBLIC_API_URL;
  if (apiUrl) {
    try {
      const parsed = new URL(apiUrl);
      const protocol = parsed.protocol.replace(":", "");
      if (protocol === "http" || protocol === "https") {
        const entry = {
          protocol,
          hostname: parsed.hostname,
          ...(parsed.port ? { port: parsed.port } : {}),
          pathname: "/**",
        };
        const exists = patterns.some(
          (p) =>
            p.protocol === entry.protocol &&
            p.hostname === entry.hostname &&
            (p.port || "") === (entry.port || "")
        );
        if (!exists) {
          patterns.unshift(entry);
        }
      }
    } catch {
      // Ignore invalid env URL during static config parse
    }
  }

  return patterns;
};

/** @type {import('next').NextConfig} */
const nextConfig = {
  /* config options here */
  experimental: {
    agentFeedback: true,
  },
  images: {
    remotePatterns: buildRemotePatterns(),
  },
  turbopack: {
    rules: {
      "*.css": {
        condition: {
          all: [
            { not: "foreign" },
            { not: { path: /\.module\.css$/ } },
          ],
        },
        loaders: [
          {
            loader: "@tailwindcss/turbopack",
            options: {
              base: path.resolve(process.cwd(), "src"),
            },
          },
        ],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
