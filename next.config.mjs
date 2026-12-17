import path from "node:path";

/** @type {import('next').NextConfig} */
const nextConfig = {
  /* config options here */
  experimental: {
    agentFeedback: true,
  },
  images: {
    remotePatterns: [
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
    ],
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
