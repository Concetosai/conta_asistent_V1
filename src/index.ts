import express, { Request, Response } from 'express';
import { PrismaClient } from '@prisma/client';

const app = express();
const prisma = new PrismaClient();
const PORT = process.env.PORT || 3001;

app.use(express.json());

app.get('/health', (req: Request, res: Response) => {
  res.status(200).json({ status: 'ok', message: 'Conta Agent V2 API is running' });
});

app.get('/api/emisores', async (req: Request, res: Response) => {
  try {
    const emisores = await prisma.emisores.findMany({ take: 10 });
    res.status(200).json({ success: true, count: emisores.length, data: emisores });
  } catch (error) {
    console.error('Error al consultar la base de datos:', error);
    res.status(500).json({ success: false, message: 'Error interno del servidor' });
  }
});

app.listen(PORT, () => {
  console.log('✅ Servidor corriendo en http://localhost:' + PORT);
});

process.on('SIGINT', async () => {
  await prisma.$disconnect();
  console.log('\n🔌 Conexión a la base de datos cerrada.');
  process.exit(0);
});
