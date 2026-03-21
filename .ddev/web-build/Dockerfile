RUN curl -sSL https://packages.sury.org/php/apt.gpg | gpg --dearmor -o /usr/share/keyrings/deb.sury.org-main.gpg 2>/dev/null || true
RUN apt-get update -o Acquire::AllowInsecureRepositories=true || apt-get update --allow-unauthenticated || true
RUN DEBIAN_FRONTEND=noninteractive apt-get install -y --allow-unauthenticated python3 python3-pip python3-venv gdal-bin libgdal-dev && rm -rf /var/lib/apt/lists/*
RUN python3 -m venv /opt/geo-venv
RUN /opt/geo-venv/bin/pip install --no-cache-dir "geopandas>=0.14" "rasterio>=1.3" "matplotlib>=3.8" "folium>=0.15" "shapely>=2.0" "pyproj>=3.6" numpy "fiona>=1.9"
