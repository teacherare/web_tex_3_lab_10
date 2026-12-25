const statisticsFooter = document.querySelector("[data-statistics-url]");
const statisticKeys = [
  "last_update_date",
  "message_count",
  "latest_commenter",
  "site_launch_date",
  "total_views",
  "online_users",
];

if (statisticsFooter) {
  const statisticsUrl = statisticsFooter.dataset.statisticsUrl;
  const statisticElements = new Map(
    statisticKeys.map((key) => [
      key,
      statisticsFooter.querySelector(`[data-statistic="${key}"]`),
    ]),
  );
  let isUpdating = false;

  function formatStatistic(key, value) {
    if (value === null) {
      return "—";
    }

    if (value === undefined) {
      throw new Error(`Missing value for portfolio statistic: ${key}`);
    }

    if (key === "last_update_date" || key === "site_launch_date") {
      if (typeof value !== "string") {
        throw new Error(`Invalid date for portfolio statistic: ${key}`);
      }

      const dateParts = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
      const parsedDate = new Date(`${value}T00:00:00Z`);

      if (
        !dateParts ||
        Number.isNaN(parsedDate.getTime()) ||
        parsedDate.toISOString().slice(0, 10) !== value
      ) {
        throw new Error(`Invalid date for portfolio statistic: ${key}`);
      }

      return `${dateParts[3]}.${dateParts[2]}.${dateParts[1]}`;
    }

    return String(value);
  }

  async function updateStatistics() {
    if (isUpdating) {
      return;
    }

    isUpdating = true;

    try {
      const response = await fetch(statisticsUrl, {
        headers: { Accept: "application/json" },
        cache: "no-store",
      });

      if (!response.ok) {
        throw new Error(`Statistics request failed with status ${response.status}`);
      }

      const statistics = await response.json();

      if (statistics === null || typeof statistics !== "object" || Array.isArray(statistics)) {
        throw new Error("Statistics response must be a JSON object");
      }

      const displayValues = new Map();

      for (const key of statisticKeys) {
        if (!Object.prototype.hasOwnProperty.call(statistics, key)) {
          throw new Error(`Missing portfolio statistic: ${key}`);
        }

        const element = statisticElements.get(key);

        if (!element) {
          throw new Error(`Missing Footer element for portfolio statistic: ${key}`);
        }

        displayValues.set(key, formatStatistic(key, statistics[key]));
      }

      for (const [key, value] of displayValues) {
        statisticElements.get(key).textContent = value;
      }
    } catch (error) {
      console.error("Unable to update portfolio statistics.", error);
    } finally {
      isUpdating = false;
    }
  }

  void updateStatistics();
  window.setInterval(() => {
    void updateStatistics();
  }, 30_000);
}
