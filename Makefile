# nuage_dsfr : archive de déploiement au format appstore Nextcloud
# (<app_id>/ à la racine de l'archive), sans dépendance ni build.
#
#   make dist          -> build/nuage_dsfr-v<version>.tar.gz
#   make deploy-local  -> copie l'archive dans ../appli/apps/ (pose Ansible,
#                         rôle nc-apps-local, version épinglée dans pinned_apps)
#   make release       -> release GitHub du tag v<version>, archive jointe (celle
#                         de mim-libre est faite par .gitlab-ci.yml au tag)
#   make sign          -> signature appstore (clé ~/.nextcloud/certificates/)
#   make lint          -> php -l sur les sources, forme des feuilles CSS
#
# La version est celle de appinfo/info.xml : la bumper là, nulle part ailleurs.
# L'archive est reproductible : un même commit donne la même empreinte partout.

app_name  = nuage_dsfr
version  := $(shell grep -oPm1 '(?<=<version>)[^<]+' appinfo/info.xml)
build_dir = build
stage_dir = $(build_dir)/stage
archive   = $(build_dir)/$(app_name)-v$(version).tar.gz
appli_dir = ../appli/apps
cert_dir  = $(HOME)/.nextcloud/certificates
github    = n-iv/nuage_dsfr
epoch    := $(shell git log -1 --format=%ct)

.PHONY: all dist deploy-local release notes sign lint clean version

all: dist

version:
	@echo $(version)

lint:
	@for f in $$(find lib -name '*.php'); do php -l $$f >/dev/null || exit 1; done
	@python3 tools/lint-css.py css/*.css
	@echo "lint OK"

dist: clean lint
	mkdir -p $(stage_dir)
	rsync -a \
		--exclude=/.git \
		--exclude=/.gitignore \
		--exclude=/.gitlab-ci.yml \
		--exclude=/build \
		--exclude=/Makefile \
		--exclude=/publiccode.yml \
		--exclude=/docs \
		--exclude=/tools \
		./ $(stage_dir)/$(app_name)/
	tar -c --sort=name --mtime=@$(epoch) --owner=0 --group=0 --numeric-owner --mode='u=rwX,go=rX' \
		-C $(stage_dir) $(app_name) | gzip -n9 > $(archive)
	rm -rf $(stage_dir)
	cd $(build_dir) && sha256sum $(notdir $(archive)) > $(notdir $(archive)).sha256
	@echo "$(archive)"

# Section du CHANGELOG de la version courante.
notes:
	@mkdir -p $(build_dir)
	@awk '/^## \[/ { dedans = index($$0, "[$(version)]") } dedans && !/^## \[/' CHANGELOG.md > $(build_dir)/notes.md
	@test -s $(build_dir)/notes.md || { echo "$(version) absente du CHANGELOG"; exit 1; }

release:
	@test -z "$$(git status --porcelain)" || { echo "modifications non commitées"; exit 1; }
	@test "$$(git rev-parse -q --verify 'v$(version)^{commit}')" = "$$(git rev-parse HEAD)" || { echo "le tag v$(version) n'est pas sur le commit courant"; exit 1; }
	$(MAKE) dist notes
	gh release create v$(version) $(archive) $(archive).sha256 --repo $(github) --verify-tag --title v$(version) --notes-file $(build_dir)/notes.md

deploy-local: dist
	@test -d $(appli_dir) || { echo "$(appli_dir) introuvable"; exit 1; }
	cp $(archive) $(appli_dir)/
	@echo "$(appli_dir)/$(notdir $(archive)) : épingler $(version) dans pinned_apps (config/inventories/group_vars/all/versions.yml)"

sign: dist
	@test -f $(cert_dir)/$(app_name).key || { echo "clé absente : $(cert_dir)/$(app_name).key"; exit 1; }
	openssl dgst -sha512 -sign $(cert_dir)/$(app_name).key $(archive) | openssl base64

clean:
	rm -rf $(build_dir)
