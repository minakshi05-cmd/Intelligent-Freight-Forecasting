FROM python:3.12-slim

WORKDIR /app

# Copy ML source and requirements
COPY ml/requirements.txt ./requirements.txt
RUN pip install --no-cache-dir -r requirements.txt

# Copy ML source code
COPY ml/src/ ./src/

# Artifacts and reports are mounted as volumes at runtime
# (see docker-compose.yml volumes section)
RUN mkdir -p /app/artifacts /app/reports /app/data

ENV ML_HOST=0.0.0.0
ENV ML_PORT=5001

EXPOSE 5001

CMD ["python", "src/app.py"]
