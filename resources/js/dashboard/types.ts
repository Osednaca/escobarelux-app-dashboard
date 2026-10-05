export type Preview = { enabled: true; synthetic: true };
export type Customer = {
  id: string;
  name: string;
  email: string;
  initials: string;
  tier: "Silver" | "Gold" | "Black";
  city: string;
  trips: number;
  spent: number;
  lastTrip: string;
  member: boolean;
  points: number;
};
export type Trip = {
  id: string;
  customer: string;
  date: string;
  time: string;
  pickup: string;
  dropoff: string;
  service: string;
  status: "Confirmado" | "En curso" | "Completado" | "Pendiente";
  amount: number;
  payment: string;
  source: string;
};
