import {useDemo} from './context';
import Connections, {ConnectorSetup} from './network-connections';
import Routers, {Pppoe} from './network-routers';
import Jobs from './network-jobs';
export default function NetworkPages(){const{route}=useDemo();if(route.path==='/tenant/connector')return <ConnectorSetup/>;if(route.path==='/tenant/routers')return <Routers/>;if(route.path==='/tenant/pppoe')return <Pppoe/>;if(route.path==='/tenant/jobs')return <Jobs/>;return <Connections/>;}
