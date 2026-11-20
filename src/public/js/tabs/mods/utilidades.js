const NOMBRES_LOADER = {
  fabric: "Fabric",
  forge: "Forge",
  neoforge: "NeoForge",
  quilt: "Quilt",
  paper: "Paper",
  purpur: "Purpur",
  spigot: "Spigot",
  bukkit: "Bukkit",
  bungeecord: "BungeeCord",
  velocity: "Velocity",
  sponge: "Sponge",
};

export function nombreLoader(loader) {
  if (!loader) return "Desconocido";
  return NOMBRES_LOADER[loader] ?? loader;
}

// Loaders que Modrinth considera compatibles entre sí.
export function loadersCompatibles(loader) {
  switch (loader) {
    case "paper":
    case "purpur":
      return [loader, "spigot", "bukkit"];
    case "spigot":
      return ["spigot", "bukkit"];
    default:
      return loader ? [loader] : [];
  }
}

export function esPlugin(servidor) {
  return servidor?.tipo === "PLUGIN";
}
