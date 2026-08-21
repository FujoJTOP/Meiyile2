import { del, get, post, put, unwrapApiData } from "./client";

export function fetchUnits(params, config = {}) {
  return get("/units", params, config).then((response) =>
    unwrapApiData(response)
  );
}

export function createUnit(data, config = {}) {
  return post("/units", data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function updateUnit(id, data, config = {}) {
  return put(`/units/${id}`, data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function deleteUnit(id, config = {}) {
  return del(`/units/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}

export function fetchPriceTypes(config = {}) {
  return get("/price-types", null, config).then((response) =>
    unwrapApiData(response)
  );
}
