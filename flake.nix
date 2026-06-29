{
  description = "Environment for SurrealDB support in Laravel";

  inputs = {
    nixpkgs.url = "github:NixOS/nixpkgs/nixos-unstable";
    flake-utils.url = "github:numtide/flake-utils";
  };

  outputs = { self, nixpkgs, flake-utils, ... }:
    flake-utils.lib.eachDefaultSystem (system:
      let
        pkgs = import nixpkgs { inherit system; config.allowUnfree = true; };
        php85Environment = pkgs.php85.buildEnv {
          extensions = { enabled, all }:
            enabled ++ (with all; [
              intl
              mbstring
              xml
              zip
              openssl
              curl
            ]);
          extraConfig = ''
            memory_limit = 512M
            max_execution_time = 300
            display_errors = On
            error_reporting = E_ALL
          '';
        };
      in
      {
        devShells.default = pkgs.mkShell {
          name = "laravel-surreal-devshell";
          buildInputs = with pkgs; [
            git
            git-lfs
            php85Environment
            php85Packages.composer
            php85Packages.phpmd
            mago
            dprint
            dprint-plugins.dprint-plugin-json
            dprint-plugins.g-plane-pretty_yaml
            dprint-plugins.dprint-plugin-markdown
            dprint-plugins.dprint-plugin-mago
            dprint-plugins.g-plane-malva
            dprint-plugins.dprint-plugin-oxc
            surrealdb
            nixfmt
            supervise
            jq
          ];

          shellHook = with pkgs; ''
            export PATH="$PWD/vendor/bin:${surrealdb}/bin:$PATH"

            if [ ! -d vendor ]; then
              echo "🐘  Missing vendor folder: running composer install..."
              composer install
            fi

            echo "🐘  Welcome to the Development Environment!"
            echo "PHP: ${php85Environment.version}"
            echo "Mago: $(mago --version 2>/dev/null || echo 'installed')"
            echo "Pest: $(pest --version 2>/dev/null || echo 'installed')"
            echo "Dprint: $(dprint --version 2>/dev/null || echo 'installed')"
            jq -n '{plugins: $ARGS.positional}' --args \
              "${dprint-plugins.dprint-plugin-json}/plugin.wasm" \
              "${dprint-plugins.g-plane-pretty_yaml}/plugin.wasm" \
              "${dprint-plugins.dprint-plugin-markdown}/plugin.wasm" \
              "${dprint-plugins.dprint-plugin-mago}/plugin.wasm" \
              "${dprint-plugins.g-plane-malva}/plugin.wasm" \
              "${dprint-plugins.dprint-plugin-oxc}/plugin.wasm" \
            > dprint.local.json

            surreal start --namespace public --db develop —port 8000 &
            echo "🐘  SurrealDB: $(surreal --version 2>/dev/null) on http://localhost:8000"
            trap 'kill \%$!' EXIT 2>/dev/null
          '';
        };
      }
    );
}