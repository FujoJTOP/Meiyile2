import { get, unwrapApiData } from "./client";

export function fetchEntryOrders(params = {}, config = {}) {
  return get("/entry-orders", params, config).then((response) =>
    unwrapApiData(response)
  );
}
