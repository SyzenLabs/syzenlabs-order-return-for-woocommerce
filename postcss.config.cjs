module.exports = {
  plugins: [
    require("@tailwindcss/postcss")(),
    require("postcss-prefix-selector")({
      prefix: "#syzerma-admin",
      transform(prefix, selector, prefixedSelector) {
        if (selector.startsWith("body:has(#syzerma-admin)")) return selector;
        if (selector === ":root" || selector === ":host") return prefix;
        if (selector.startsWith("#syzerma-admin")) return selector;
        return prefixedSelector;
      },
    }),
  ],
};
