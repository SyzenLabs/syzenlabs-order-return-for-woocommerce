const path = require("path");
const defaultConfig = require("@wordpress/scripts/config/webpack.config");
const DependencyExtractionWebpackPlugin = require("@wordpress/dependency-extraction-webpack-plugin");

module.exports = {
  ...defaultConfig,
  entry: { admin: path.resolve(__dirname, "admin/src/main.jsx") },
  output: {
    ...defaultConfig.output,
    path: path.resolve(__dirname, "assets/build"),
    filename: "[name].js",
    chunkFilename: "chunks/[name].[contenthash:8].js",
    publicPath: "auto",
    uniqueName: "syzermaAdmin",
  },
  resolve: {
    ...defaultConfig.resolve,
    alias: {
      ...defaultConfig.resolve.alias,
      "@": path.resolve(__dirname, "admin/src"),
    },
  },
  // WordPress 6.5 supplies React 18 but does not register react-jsx-runtime.
  // Bundle the small React 18 JSX helpers, while reusing WordPress's React itself.
  plugins: [
    ...defaultConfig.plugins.filter(
      (plugin) => !(plugin instanceof DependencyExtractionWebpackPlugin),
    ),
    new DependencyExtractionWebpackPlugin({
      requestToExternal: (request) =>
        /^react\/jsx(?:-dev)?-runtime$/.test(request) ? false : undefined,
    }),
  ],
};
